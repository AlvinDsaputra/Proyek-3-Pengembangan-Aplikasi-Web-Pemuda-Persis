<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\SuratKeluar\Http\Requests\RequestRevisionRequest;
use Modules\SuratKeluar\Models\LetterVariable;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Modules\SuratKeluar\Services\LetterPreviewService;
use Modules\SuratKeluar\Services\OutgoingLetterApprovalService;

class OutgoingLetterApprovalController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly OutgoingLetterApprovalService $approvalService,
        private readonly LetterPreviewService $letterPreviewService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewApprovalQueue', OutgoingLetter::class);

        $status = $request->string('status')->toString();
        if (! in_array($status, ['pending_approval', 'revision_needed', 'approved', 'final', 'all'], true)) {
            $status = 'pending_approval';
        }

        $letters = OutgoingLetter::query()
            ->with([
                'letterType:id,code,name',
                'letterDestinationCode:id,code,name',
                'createdBy:id,name',
                'approvedBy:id,name',
            ])
            ->where('status', '!=', 'draft')
            ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->when($request->filled('search'), function (Builder $q) use ($request): void {
                $term = trim((string) $request->input('search'));
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('letter_number', 'like', "%{$term}%")
                        ->orWhere('subject', 'like', "%{$term}%")
                        ->orWhere('recipient_name', 'like', "%{$term}%");
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending_approval' THEN 0 ELSE 1 END")
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $counts = OutgoingLetter::query()
            ->where('status', '!=', 'draft')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('surat-keluar.persetujuan.index', [
            'letters'       => $letters,
            'activeStatus'  => $status,
            'pendingCount'  => (int) ($counts['pending_approval'] ?? 0),
            'revisionCount' => (int) ($counts['revision_needed'] ?? 0),
            'approvedCount' => (int) ($counts['approved'] ?? 0) + (int) ($counts['final'] ?? 0),
        ]);
    }

    public function show(OutgoingLetter $letter): View
    {
        $this->authorize('viewApprovalQueue', OutgoingLetter::class);

        abort_if($letter->isDraft(), 404);

        $letter->load([
            'letterType',
            'letterDestinationCode',
            'letterTemplate',
            'organizationalPeriod',
            'createdBy',
            'approvedBy',
            'approvalLogs.user',
        ]);

        $variableDefs = LetterVariable::all()->keyBy('key');
        $previewHtml = $this->letterPreviewService->renderForLetter($letter);

        return view('surat-keluar.persetujuan.show', compact('letter', 'variableDefs', 'previewHtml'));
    }

    public function approve(Request $request, OutgoingLetter $letter): RedirectResponse
    {
        $this->authorize('approve', $letter);

        $validated = $request->validate([
            'approval_note' => ['nullable', 'string', 'max:500'],
        ]);

        $approved = $this->approvalService->approve(
            $letter,
            $request->user(),
            $validated['approval_note'] ?? null,
        );

        return redirect()
            ->route('surat-keluar.persetujuan.show', $approved)
            ->with('success', "Surat {$approved->letter_number} berhasil disetujui.");
    }

    public function requestRevision(RequestRevisionRequest $request, OutgoingLetter $letter): RedirectResponse
    {
        $updated = $this->approvalService->requestRevision(
            $letter,
            $request->user(),
            $request->validated('revision_note'),
        );

        return redirect()
            ->route('surat-keluar.persetujuan.show', $updated)
            ->with('success', "Permintaan revisi untuk surat {$updated->letter_number} telah dikirim ke Sekretaris.");
    }
}
