<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Modules\SuratKeluar\Services\LetterPreviewService;

class LetterPreviewController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly LetterPreviewService $previewService
    ) {}

    /**
     * Pratinjau real-time via Fetch API saat Sekretaris mengisi form draf (tanpa menyimpan).
     */
    public function live(Request $request): JsonResponse
    {
        $existing = $request->filled('letter_id')
            ? OutgoingLetter::find($request->integer('letter_id'))
            : null;

        if ($existing) {
            $this->authorize('preview', $existing);
        } else {
            $this->authorize('previewDraft', OutgoingLetter::class);
        }

        $data = $request->validate([
            'letter_type_id'             => ['nullable', 'integer'],
            'letter_template_id'         => ['nullable', 'integer'],
            'letter_destination_code_id' => ['nullable', 'integer'],
            'letter_date'                => ['nullable', 'string', 'max:20'],
            'subject'                    => ['nullable', 'string', 'max:255'],
            'recipient_name'             => ['nullable', 'string', 'max:255'],
            'attachment'                 => ['nullable', 'string', 'max:100'],
            'body'                       => ['nullable', 'string'],
            'variables_data'             => ['nullable', 'array'],
        ]);

        $html = $this->previewService->renderFromPayload($data, $request->user(), $existing);

        return response()->json([
            'html' => $html,
        ]);
    }

    /**
     * Pratinjau surat tersimpan (dipakai di halaman detail draf & pemeriksaan Ketua PD).
     */
    public function show(OutgoingLetter $draf): JsonResponse
    {
        $this->authorize('preview', $draf);

        return response()->json([
            'html' => $this->previewService->renderForLetter($draf),
        ]);
    }
}
