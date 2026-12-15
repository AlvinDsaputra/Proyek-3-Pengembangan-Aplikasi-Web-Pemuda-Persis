<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Kegiatan\Events\ActivityChanged;
use Modules\Kegiatan\Http\Requests\CancelActivityRequest;
use Modules\Kegiatan\Http\Requests\SaveActivityRequest;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivitySession;
use Modules\Kegiatan\Models\Department;
use Throwable;

class ActivityManagementController extends Controller
{
    private const NOTIFIABLE_FIELDS = [
        'department_id',
        'name',
        'speaker_name',
        'location',
        'contact_person',
        'start_datetime',
        'end_datetime',
        'quota',
        'description',
    ];

    public function index(): View
    {
        $activities = Activity::query()
            ->with(['department', 'sessions'])
            ->withCount('activeRegistrations')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('kegiatan.management.index', compact('activities'));
    }

    public function create(): View
    {
        return view('kegiatan.management.form', [
            'activity' => null,
            'departments' => Department::query()->orderBy('name')->get(),
            'sessionRows' => $this->sessionFormRows(null),
        ]);
    }

    public function store(SaveActivityRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $sessions = $validated['sessions'];
        unset($validated['sessions'], $validated['remove_banner'], $validated['banner']);
        $bannerPath = $this->storeBanner($request);

        try {
            DB::transaction(function () use ($request, $validated, $sessions, $bannerPath): void {
                $activity = Activity::create(array_merge($validated, $this->scheduleAttributes($sessions), [
                    'created_by' => $request->user()->id,
                    'slug' => $this->uniqueSlug($validated['name']),
                    'status' => 'draft',
                    'banner_path' => $bannerPath,
                ]));

                $this->syncSessions($activity, $sessions);
            });
        } catch (Throwable $exception) {
            if ($bannerPath !== null) {
                Storage::disk('public')->delete($bannerPath);
            }

            throw $exception;
        }

        return to_route('kegiatan.management.index')
            ->with('success', 'Draf kegiatan berhasil dibuat.');
    }

    public function edit(Activity $activity): View
    {
        $this->ensureEditable($activity);
        $activity->load('sessions');

        return view('kegiatan.management.form', [
            'activity' => $activity,
            'departments' => Department::query()->orderBy('name')->get(),
            'sessionRows' => $this->sessionFormRows($activity),
        ]);
    }

    public function update(SaveActivityRequest $request, Activity $activity): RedirectResponse
    {
        $this->ensureEditable($activity);

        $validated = $request->validated();
        $sessions = $validated['sessions'];
        unset($validated['sessions']);
        $removeBanner = (bool) ($validated['remove_banner'] ?? false);
        unset($validated['remove_banner'], $validated['banner']);
        $originalStatus = $activity->status;
        $previousBannerPath = $activity->banner_path;
        $newBannerPath = $this->storeBanner($request);
        $bannerPath = $newBannerPath ?? ($removeBanner ? null : $previousBannerPath);

        try {
            $changes = DB::transaction(function () use ($activity, $validated, $sessions, $bannerPath): array {
                $previousSessions = $this->sessionSnapshot($activity);

                $activity->fill($validated);
                $activity->fill($this->scheduleAttributes($sessions));
                $activity->fill(['banner_path' => $bannerPath]);
                $changes = $this->notificationChanges($activity);

                if ($activity->isDirty()) {
                    $activity->save();
                }

                $this->syncSessions($activity, $sessions);

                $currentSessions = $this->sessionSnapshot($activity);
                if ($previousSessions !== $currentSessions) {
                    $activity->touch();
                    $changes['sessions'] = [
                        'from' => $previousSessions,
                        'to' => $currentSessions,
                    ];
                }

                return $changes;
            });
        } catch (Throwable $exception) {
            if ($newBannerPath !== null) {
                Storage::disk('public')->delete($newBannerPath);
            }

            throw $exception;
        }

        if ($previousBannerPath !== null && $previousBannerPath !== $bannerPath) {
            Storage::disk('public')->delete($previousBannerPath);
        }

        if ($originalStatus !== 'draft' && $changes !== []) {
            ActivityChanged::dispatch($activity, 'updated', $changes);
        }

        return to_route('kegiatan.management.index')
            ->with('success', 'Kegiatan berhasil diperbarui.');
    }

    public function publish(Activity $activity): RedirectResponse
    {
        if ($activity->status !== 'draft') {
            return back()->withErrors([
                'activity' => 'Hanya kegiatan berstatus Draf yang dapat dipublikasikan.',
            ]);
        }

        if ($activity->sessions()->doesntExist()) {
            return back()->withErrors([
                'activity' => 'Lengkapi minimal satu sesi sebelum mempublikasikan kegiatan.',
            ]);
        }

        $activity->update(['status' => 'published']);

        return to_route('kegiatan.management.index')
            ->with('success', 'Kegiatan berhasil dipublikasikan.');
    }

    public function close(Activity $activity): RedirectResponse
    {
        if ($activity->status !== 'published') {
            return to_route('kegiatan.management.index')
                ->withErrors(['activity' => 'Hanya kegiatan yang sedang dibuka yang dapat ditutup pendaftarannya.']);
        }

        $activity->update(['status' => 'closed']);

        return to_route('kegiatan.management.index')
            ->with('success', 'Pendaftaran kegiatan berhasil ditutup.');
    }

    public function reopen(Activity $activity): RedirectResponse
    {
        if ($activity->status !== 'closed') {
            return to_route('kegiatan.management.index')
                ->withErrors(['activity' => 'Hanya kegiatan yang ditutup yang dapat dibuka kembali pendaftarannya.']);
        }

        if (! $activity->beforeRegistrationDeadline()) {
            return to_route('kegiatan.management.index')
                ->withErrors(['activity' => 'Pendaftaran tidak dapat dibuka kembali karena tanggal sesi pertama sudah lewat.']);
        }

        $activity->update(['status' => 'published']);

        return to_route('kegiatan.management.index')
            ->with('success', 'Pendaftaran kegiatan berhasil dibuka kembali.');
    }

    public function cancel(Activity $activity): View|RedirectResponse
    {
        if (in_array($activity->status, ['completed', 'cancelled'], true)) {
            return to_route('kegiatan.management.index')
                ->withErrors(['activity' => 'Kegiatan selesai atau sudah dibatalkan tidak dapat dibatalkan kembali.']);
        }

        return view('kegiatan.management.cancel', compact('activity'));
    }

    public function storeCancellation(CancelActivityRequest $request, Activity $activity): RedirectResponse
    {
        if (in_array($activity->status, ['completed', 'cancelled'], true)) {
            return to_route('kegiatan.management.index')
                ->withErrors(['activity' => 'Kegiatan selesai atau sudah dibatalkan tidak dapat dibatalkan kembali.']);
        }

        $cancellationReason = $request->validated()['cancellation_reason'];
        $previousReason = $activity->cancellation_reason;

        $activity->update([
            'status' => 'cancelled',
            'cancellation_reason' => $cancellationReason,
        ]);

        ActivityChanged::dispatch($activity, 'cancelled', [
            'cancellation_reason' => [
                'from' => $previousReason,
                'to' => $cancellationReason,
            ],
        ]);

        return to_route('kegiatan.management.index')
            ->with('success', 'Kegiatan berhasil dibatalkan. Pemberitahuan peserta siap diproses.');
    }

    private function ensureEditable(Activity $activity): void
    {
        abort_if(in_array($activity->status, ['completed', 'cancelled'], true), 404);
    }

    private function storeBanner(SaveActivityRequest $request): ?string
    {
        if (! $request->hasFile('banner')) {
            return null;
        }

        $path = $request->file('banner')->store('kegiatan/banner', 'public');

        return $path === false ? null : $path;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sessions
     * @return array{start_datetime: CarbonImmutable, end_datetime: CarbonImmutable|null, location: string}
     */
    private function scheduleAttributes(array $sessions): array
    {
        $ordered = collect($sessions)
            ->sortBy(fn (array $session): int => CarbonImmutable::parse($session['start_datetime'], 'Asia/Jakarta')->getTimestamp())
            ->values();

        $firstSession = $ordered->first();
        $endDatetime = $ordered
            ->pluck('end_datetime')
            ->filter()
            ->map(fn (string $value): CarbonImmutable => CarbonImmutable::parse($value, 'Asia/Jakarta'))
            ->sort()
            ->last();

        $offlineSession = $ordered->first(fn (array $session): bool => $session['mode'] === 'offline');
        $location = $offlineSession['location']
            ?? $firstSession['location']
            ?? 'Daring (online)';

        return [
            'start_datetime' => CarbonImmutable::parse($firstSession['start_datetime'], 'Asia/Jakarta'),
            'end_datetime' => $endDatetime,
            'location' => $location,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $sessions
     */
    private function syncSessions(Activity $activity, array $sessions): void
    {
        $existingSessions = $activity->sessions()->get()->keyBy('id');
        $retainedIds = [];

        foreach ($sessions as $session) {
            $attributes = Arr::only($session, [
                'name',
                'start_datetime',
                'end_datetime',
                'mode',
                'location',
                'meeting_url',
            ]);
            $attributes['location'] = $attributes['mode'] === 'offline' ? ($attributes['location'] ?? null) : null;
            $attributes['meeting_url'] = $attributes['mode'] === 'online' ? ($attributes['meeting_url'] ?? null) : null;

            $id = isset($session['id']) ? (int) $session['id'] : null;
            if ($id !== null && $existingSessions->has($id)) {
                $existingSession = $existingSessions->get($id);
                $existingSession->fill($attributes);

                if ($existingSession->isDirty()) {
                    $existingSession->save();
                }

                $retainedIds[] = $id;

                continue;
            }

            $activity->sessions()->create($attributes);
        }

        foreach ($existingSessions->except($retainedIds) as $session) {
            if ($session->attendances()->exists()) {
                throw ValidationException::withMessages([
                    'sessions' => "Sesi \"{$session->name}\" sudah memiliki catatan presensi dan tidak dapat dihapus.",
                ]);
            }

            $session->delete();
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sessionSnapshot(Activity $activity): array
    {
        return $activity->sessions()->get()
            ->map(fn (ActivitySession $session): array => [
                'id' => $session->id,
                'name' => $session->name,
                'start_datetime' => $session->start_datetime?->format('Y-m-d H:i:s'),
                'end_datetime' => $session->end_datetime?->format('Y-m-d H:i:s'),
                'mode' => $session->mode,
                'location' => $session->location,
                'meeting_url' => $session->meeting_url,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sessionFormRows(?Activity $activity): array
    {
        $oldSessions = old('sessions');
        if (is_array($oldSessions) && $oldSessions !== []) {
            return array_values($oldSessions);
        }

        if ($activity) {
            return $activity->sessions
                ->map(fn (ActivitySession $session): array => [
                    'id' => $session->id,
                    'name' => $session->name,
                    'start_datetime' => $session->start_datetime?->format('Y-m-d\TH:i'),
                    'end_datetime' => $session->end_datetime?->format('Y-m-d\TH:i'),
                    'mode' => $session->mode,
                    'location' => $session->location,
                    'meeting_url' => $session->meeting_url,
                ])
                ->values()
                ->all();
        }

        return [[
            'id' => null,
            'name' => 'Sesi utama',
            'start_datetime' => '',
            'end_datetime' => '',
            'mode' => 'offline',
            'location' => '',
            'meeting_url' => '',
        ]];
    }

    /**
     * @return array<string, array{from: mixed, to: mixed}>
     */
    private function notificationChanges(Activity $activity): array
    {
        $changes = [];
        $dirtyAttributes = array_intersect_key(
            $activity->getDirty(),
            array_flip(self::NOTIFIABLE_FIELDS),
        );

        foreach ($dirtyAttributes as $attribute => $newValue) {
            $changes[$attribute] = [
                'from' => $activity->getRawOriginal($attribute),
                'to' => $newValue,
            ];
        }

        return $changes;
    }

    private function uniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name) ?: 'kegiatan';
        $slug = $baseSlug;
        $suffix = 2;

        while (Activity::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
