<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\DokumenAset\Http\Requests\FilterAsetRequest;
use Modules\DokumenAset\Models\AssetCondition;
use Modules\DokumenAset\Models\AssetType;
use Modules\DokumenAset\Models\Aset;
use Modules\DokumenAset\Services\AsetRecapExcelService;
use Symfony\Component\HttpFoundation\Response;

class ReportAsetController extends Controller
{
    private const FALLBACK_ORG_NAME = 'PD Pemuda Persis';
    private const TIMEZONE = 'Asia/Jakarta';
    private const XLSX_MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    private const DATE_FORMAT = 'd/m/Y';

    // Rekap = unduhan Excel dari hasil filter yang sedang aktif di halaman aset
    public function export(FilterAsetRequest $request, AsetRecapExcelService $excel): Response
    {
        $filters = $request->filterValues();
        $now = now(self::TIMEZONE);

        $rows = Aset::query()
            ->with(['type', 'condition', 'creator'])
            ->applyFilters($filters)
            ->orderBy('acquired_at')
            ->orderBy('inventory_number')
            ->get()
            ->map(fn (Aset $aset) => [
                $aset->inventory_number,
                $aset->name,
                $aset->type?->name,
                $aset->condition?->name,
                $aset->quantity,
                $aset->acquisition_price,
                $aset->acquired_at->format(self::DATE_FORMAT),
                $aset->status,
                $aset->description,
                $aset->creator?->name,
            ]);

        $content = $excel->build(
            DB::table('organization_profiles')->value('org_name') ?: self::FALLBACK_ORG_NAME,
            [
                'Dicetak: ' . $now->format(self::DATE_FORMAT . ' H:i'),
                'Filter: ' . $this->describeFilters($filters),
                'Total: ' . $rows->count() . ' aset',
            ],
            $rows
        );

        // Buang output liar (mis. newline dari file PHP lain) yang sudah tertampung,
        // supaya byte pertama unduhan benar-benar "PK" dan Excel mau membukanya.
        if (! app()->runningUnitTests()) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
        }

        return response($content, 200, [
            'Content-Type' => self::XLSX_MIME,
            'Content-Disposition' => 'attachment; filename="rekap-aset-' . $now->format('Ymd-Hi') . '.xlsx"',
            'Content-Length' => (string) strlen($content),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function describeFilters(array $filters): string
    {
        $status = ($filters['status'] ?? null) === Aset::STATUS_DIARSIPKAN
            ? Aset::STATUS_DIARSIPKAN
            : Aset::STATUS_TERCATAT;

        $parts = ['Status ' . $status];

        if (! empty($filters['search'])) {
            $parts[] = 'Kata kunci "' . $filters['search'] . '"';
        }

        if (! empty($filters['asset_type_id'])) {
            $parts[] = 'Jenis ' . (AssetType::find($filters['asset_type_id'])?->name ?? '-');
        }

        if (! empty($filters['asset_condition_id'])) {
            $parts[] = 'Kondisi ' . (AssetCondition::find($filters['asset_condition_id'])?->name ?? '-');
        }

        if (! empty($filters['tanggal_dari']) || ! empty($filters['tanggal_sampai'])) {
            $dari = empty($filters['tanggal_dari'])
                ? 'awal'
                : Carbon::parse($filters['tanggal_dari'])->format(self::DATE_FORMAT);
            $sampai = empty($filters['tanggal_sampai'])
                ? 'sekarang'
                : Carbon::parse($filters['tanggal_sampai'])->format(self::DATE_FORMAT);
            $parts[] = "Perolehan {$dari} s/d {$sampai}";
        }

        return implode('; ', $parts);
    }
}
