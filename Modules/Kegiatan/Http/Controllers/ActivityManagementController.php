<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Kegiatan\Events\ActivityChanged;
use Modules\Kegiatan\Http\Requests\CancelActivityRequest;
use Modules\Kegiatan\Http\Requests\SaveActivityRequest;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\Department;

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
            ->with('department')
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
        ]);
    }

    public function store(SaveActivityRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Activity::create(array_merge($validated, [
            'created_by' => $request->user()->id,
            'slug' => $this->uniqueSlug($validated['name']),
            'status' => 'draft',
        ]));

        return to_route('kegiatan.management.index')
            ->with('success', 'Draf kegiatan berhasil dibuat.');
    }

    public function edit(Activity $activity): View
    {
        $this->ensureEditable($activity);

        return view('kegiatan.management.form', [
            'activity' => $activity,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    public function update(SaveActivityRequest $request, Activity $activity): RedirectResponse
    {
        $this->ensureEditable($activity);

        $originalStatus = $activity->status;
        $activity->fill($request->validated());
        $changes = $this->notificationChanges($activity);

        if ($activity->isDirty()) {
            $activity->save();

            if ($originalStatus !== 'draft' && $changes !== []) {
                ActivityChanged::dispatch($activity, 'updated', $changes);
            }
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

        $activity->update(['status' => 'published']);

        return to_route('kegiatan.management.index')
            ->with('success', 'Kegiatan berhasil dipublikasikan.');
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
