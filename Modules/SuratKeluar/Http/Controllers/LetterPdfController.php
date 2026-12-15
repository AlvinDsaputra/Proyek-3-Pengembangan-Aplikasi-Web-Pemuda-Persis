<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Modules\SuratKeluar\Services\LetterDocxService;
use Modules\SuratKeluar\Services\LetterPdfService;
use Symfony\Component\HttpFoundation\Response;

class LetterPdfController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly LetterPdfService $pdfService,
        private readonly LetterDocxService $docxService,
    ) {}

    /**
     * Hasilkan (atau ambil dari arsip) lalu unduh berkas PDF surat final (DEV-07, AC-15, AC-16).
     */
    public function download(Request $request, OutgoingLetter $draf): Response
    {
        $this->authorize('downloadPdf', $draf);

        if (! $draf->isApprovedOrFinal()) {
            $message = 'PDF hanya dapat dihasilkan untuk surat yang sudah disetujui.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()
                ->route('surat-keluar.draf.show', $draf)
                ->with('error', $message);
        }

        $storagePath = $this->pdfService->generateAndStore($draf);
        $filename = $this->pdfService->downloadFilename($draf);

        return Storage::disk('local')->download($storagePath, $filename, [
            'Content-Type'  => 'application/pdf',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Unduh berkas Word (.docx) murni hasil pengisian placeholder template asli surat.
     */
    public function downloadDocx(Request $request, OutgoingLetter $draf): Response
    {
        $this->authorize('downloadPdf', $draf);

        if (! $draf->isApprovedOrFinal()) {
            $message = 'Dokumen hanya dapat diunduh untuk surat yang sudah disetujui.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()
                ->route('surat-keluar.draf.show', $draf)
                ->with('error', $message);
        }

        try {
            $storagePath = $this->docxService->generateAndStore($draf);
        } catch (\DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()
                ->route('surat-keluar.draf.show', $draf)
                ->with('error', $e->getMessage());
        }

        $filename = $this->docxService->downloadFilename($draf);

        return Storage::disk('local')->download($storagePath, $filename, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}
