<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SuratKeluar\Http\Requests\OutgoingLetterRequest;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\LetterVariable;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Modules\SuratKeluar\Services\LetterDate;
use Modules\SuratKeluar\Services\LetterNumberService;
use Modules\SuratKeluar\Services\LetterPreviewService;

class OutgoingLetterController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly LetterNumberService $letterNumberService,
        private readonly LetterPreviewService $letterPreviewService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', OutgoingLetter::class);

        $query = OutgoingLetter::with(['letterType', 'letterTemplate', 'createdBy'])
            ->forUser($request->user()->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), fn ($q) => $q->where('subject', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('surat-keluar.draf.index', [
            'letters' => $query,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', OutgoingLetter::class);

        $letterTypes        = LetterType::active()->orderBy('name')->get();
        $destinationCodes   = LetterDestinationCode::active()->orderBy('code')->get();

        return view('surat-keluar.draf.create', compact('letterTypes', 'destinationCodes'));
    }

    public function store(OutgoingLetterRequest $request): RedirectResponse
    {
        $this->authorize('create', OutgoingLetter::class);

        $period = OrganizationalPeriod::active();
        abort_unless($period !== null, 422, 'Belum ada periode kepengurusan aktif.');

        $data = $request->validated();
        $data['organizational_period_id'] = $period->id;
        $data['created_by']               = $request->user()->id;
        $data['status']                   = 'draft';
        $data['attachment']               = $data['attachment'] ?? '-';
        $data['variables_data']           = $this->buildVariablesData($request->templateInput(), $data, $request->user());

        $letter = DB::transaction(function () use ($data) {
            $letter = OutgoingLetter::create($data);

            return $this->letterNumberService->assignNumber($letter);
        });

        return redirect()
            ->route('surat-keluar.draf.show', $letter)
            ->with('success', 'Draft surat berhasil disimpan.');
    }

    public function show(Request $request, OutgoingLetter $draf): View
    {
        $this->authorize('view', $draf);

        $draf->load(['letterType', 'letterTemplate', 'letterDestinationCode', 'createdBy']);

        $variableDefs = LetterVariable::whereIn('key', array_keys($draf->variables_data ?? []))
            ->get()
            ->keyBy('key');

        $previewHtml = $request->user()?->can('preview', $draf)
            ? $this->letterPreviewService->renderForLetter($draf)
            : null;

        return view('surat-keluar.draf.show', [
            'letter'       => $draf,
            'variableDefs' => $variableDefs,
            'previewHtml'  => $previewHtml,
        ]);
    }

    public function edit(OutgoingLetter $draf): View
    {
        $this->authorize('update', $draf);

        $letterTypes      = LetterType::active()->orderBy('name')->get();
        $destinationCodes = LetterDestinationCode::active()->orderBy('code')->get();

        return view('surat-keluar.draf.edit', [
            'letter'           => $draf,
            'letterTypes'      => $letterTypes,
            'destinationCodes' => $destinationCodes,
        ]);
    }

    public function update(OutgoingLetterRequest $request, OutgoingLetter $draf): RedirectResponse
    {
        $this->authorize('update', $draf);

        $data = $request->validated();
        $data['attachment']     = $data['attachment'] ?? '-';
        $data['variables_data'] = $this->buildVariablesData($request->templateInput(), $data, $request->user());

        DB::transaction(function () use ($draf, $data) {
            $draf->update($data);
            $this->letterNumberService->refreshFormattedNumber($draf);
        });

        return redirect()
            ->route('surat-keluar.draf.show', $draf)
            ->with('success', 'Draft surat berhasil diperbarui.');
    }

    public function destroy(OutgoingLetter $draf): RedirectResponse
    {
        $this->authorize('delete', $draf);

        $draf->delete();

        return redirect()
            ->route('surat-keluar.draf.index')
            ->with('success', 'Draft surat berhasil dihapus.');
    }

    public function submit(OutgoingLetter $draf): RedirectResponse
    {
        $this->authorize('submit', $draf);

        DB::transaction(function () use ($draf) {
            if ($draf->letter_number === null || $draf->sequence_number === null) {
                $this->letterNumberService->assignNumber($draf);
            }

            $draf->update([
                'status'       => 'pending_approval',
                'submitted_at' => now(),
            ]);
        });

        return redirect()
            ->route('surat-keluar.draf.show', $draf)
            ->with('success', 'Surat berhasil diajukan untuk persetujuan.');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /** Nilai variabel sumber "system" dan "form" (lihat Master Variabel) + isian template dari Sekretaris. */
    private function buildVariablesData(array $templateInput, array $data, $user): array
    {
        $date = \Carbon\Carbon::parse($data['letter_date']);

        $auto = [
            'tanggal_masehi'   => LetterDate::masehiText($date),
            'tanggal_hijriyah' => LetterDate::hijriText($date),
            'nama_ketua'       => $this->getOfficerName($user, 'ketua'),
            'npa_ketua'        => $this->getOfficerNpa($user, 'ketua'),
            'nama_sekretaris'  => $user->name,
            'npa_sekretaris'   => $user->npa ?? '',
            'perihal'          => $data['subject'],
            'kepada'           => $data['recipient_name'],
            'lampiran'         => $data['attachment'],
        ];

        return array_merge($templateInput, $auto);
    }

    private function getOfficerName($currentUser, string $role): string
    {
        // Try to find user with the given role slug from the same period/organisation
        $officer = \App\Models\User::whereHas('roles', fn ($q) => $q->where('slug', $role))->first();
        return $officer?->name ?? '';
    }

    private function getOfficerNpa($currentUser, string $role): string
    {
        $officer = \App\Models\User::whereHas('roles', fn ($q) => $q->where('slug', $role))->first();
        return $officer?->npa ?? '';
    }
}
