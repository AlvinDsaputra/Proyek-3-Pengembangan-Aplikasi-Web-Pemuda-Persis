<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\View\View;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SuratKeluar\Http\Requests\OutgoingLetterRecapRequest;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Modules\SuratKeluar\Services\OutgoingLetterRecapExcelService;
use Modules\SuratKeluar\Services\OutgoingLetterRecapService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OutgoingLetterRecapController extends Controller
{
    public function __construct(
        private readonly OutgoingLetterRecapService $recapService,
        private readonly OutgoingLetterRecapExcelService $excelService,
    ) {}

    public function index(OutgoingLetterRecapRequest $request): View
    {
        $data = $this->recapService->buildRecapData($request->validated(), false);

        $availableYears = OutgoingLetter::query()
            ->select('letter_date')
            ->whereNotNull('letter_date')
            ->get()
            ->toBase()
            ->map(fn (OutgoingLetter $l) => $l->letter_date?->year)
            ->push(now()->year)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        return view('surat-keluar.rekap.index', $data + [
            'periods'        => OrganizationalPeriod::orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'letterTypes'    => LetterType::orderBy('id')->get(['id', 'code', 'name']),
            'statusLabels'   => OutgoingLetterRecapService::STATUS_LABELS,
            'monthLabels'    => OutgoingLetterRecapService::MONTH_LABELS,
            'availableYears' => $availableYears,
        ]);
    }

    public function exportPdf(OutgoingLetterRecapRequest $request): Response
    {
        $data = $this->recapService->buildRecapData($request->validated(), true);
        $filename = 'rekap-surat-keluar-'.$data['generatedAt']->format('Ymd-His').'.pdf';

        return Pdf::loadView('surat-keluar.rekap.pdf', $data)
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false)
            ->download($filename)
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function exportCsv(OutgoingLetterRecapRequest $request): StreamedResponse
    {
        $csv = $this->recapService->buildCsvExport($request->validated());

        return response()->streamDownload(function () use ($csv): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            $delimiter = $csv['delimiter'] ?? ';';

            // UTF-8 BOM + delimiter titik koma (;) agar Excel lokal Indonesia memisahkan kolom otomatis dengan rapi.
            fwrite($handle, "\xEF\xBB\xBF");

            foreach ($csv['metaRows'] ?? [] as $metaRow) {
                fputcsv($handle, $metaRow, $delimiter, '"', '', "\r\n");
            }

            fputcsv($handle, $csv['headers'], $delimiter, '"', '', "\r\n");

            foreach ($csv['rows'] as $row) {
                fputcsv($handle, $row, $delimiter, '"', '', "\r\n");
            }

            fclose($handle);
        }, $csv['filename'], [
            'Content-Type'           => 'text/csv; charset=UTF-8',
            'Cache-Control'          => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportExcel(OutgoingLetterRecapRequest $request): Response
    {
        $data = $this->recapService->buildRecapData($request->validated(), true);
        $workbook = $this->excelService->build($data);

        return response($workbook['content'], 200, [
            'Content-Type'           => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition'    => 'attachment; filename="'.$workbook['filename'].'"',
            'Cache-Control'          => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
