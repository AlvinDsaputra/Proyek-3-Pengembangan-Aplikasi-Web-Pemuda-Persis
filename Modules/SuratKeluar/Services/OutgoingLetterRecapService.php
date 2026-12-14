<?php

namespace Modules\SuratKeluar\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;

class OutgoingLetterRecapService
{
    public const STATUS_LABELS = [
        'draft'            => 'Draf',
        'pending_approval' => 'Menunggu Persetujuan',
        'revision_needed'  => 'Perlu Revisi',
        'approved'         => 'Disetujui',
        'final'            => 'Terarsip / Final',
    ];

    public const MONTH_LABELS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function buildRecapData(array $filters, bool $export = false): array
    {
        $activePeriod = OrganizationalPeriod::active();
        $selectedPeriodId = array_key_exists('period_id', $filters) && $filters['period_id'] !== null && $filters['period_id'] !== ''
            ? (int) $filters['period_id']
            : null;

        $query = $this->baseQuery($filters, $selectedPeriodId);

        $letters = $export
            ? $query->get()
            : $query->paginate(20)->withQueryString();

        $summaryPeriodId = $selectedPeriodId ?? $activePeriod?->id;
        $summaryPeriod = $summaryPeriodId
            ? OrganizationalPeriod::find($summaryPeriodId)
            : null;

        $summaryByType = $this->summaryByLetterType($summaryPeriodId);

        return [
            'letters'        => $letters,
            'totalLetters'   => $export ? $letters->count() : $letters->total(),
            'summaryByType'  => $summaryByType,
            'summaryPeriod'  => $summaryPeriod,
            'filters'        => $filters,
            'filterLabels'   => $this->filterLabels($filters, $selectedPeriodId),
            'generatedAt'    => now()->timezone('Asia/Jakarta'),
        ];
    }

    /**
     * Menyusun struktur kolom & baris CSV yang rapi untuk dibuka di Excel/Spreadsheet.
     *
     * @return array{filename: string, headers: string[], rows: array<int, array<int, string|int>>}
     */
    public function buildCsvExport(array $filters): array
    {
        $data = $this->buildRecapData($filters, true);
        $headers = [
            'No',
            'Nomor Surat',
            'Periode',
            'Kode Tujuan',
            'Jenis Surat',
            'Perihal',
            'Pihak Tujuan',
            'Tanggal Surat',
            'Tanggal Disetujui',
            'Status',
        ];

        $rows = [];
        foreach ($data['letters'] as $index => $letter) {
            $typeLabel = $letter->letterType
                ? "{$letter->letterType->code} - {$letter->letterType->name}"
                : '-';

            $rows[] = [
                $index + 1,
                $this->sanitizeCsvCell($letter->letter_number ?: 'Belum bernomor'),
                $this->sanitizeCsvCell($letter->organizationalPeriod?->name ?? '-'),
                $this->sanitizeCsvCell($letter->letterDestinationCode?->code ?? '-'),
                $this->sanitizeCsvCell($typeLabel),
                $this->sanitizeCsvCell((string) $letter->subject),
                $this->sanitizeCsvCell((string) $letter->recipient_name),
                $letter->letter_date?->format('d/m/Y') ?? '-',
                $letter->approved_at?->format('d/m/Y H:i') ?? '-',
                self::STATUS_LABELS[$letter->status] ?? $letter->status_label,
            ];
        }

        $filterSummary = empty($data['filterLabels'])
            ? 'Semua data'
            : collect($data['filterLabels'])
                ->map(fn (string $value, string $label) => "{$label}: {$value}")
                ->implode(' | ');

        $metaRows = [
            ['REKAPITULASI SURAT KELUAR - PD PEMUDA PERSIS KAB. BANDUNG'],
            ['Periode', $this->sanitizeCsvCell($data['selectedPeriod']?->name ?? 'Semua Periode')],
            ['Filter Aktif', $this->sanitizeCsvCell($filterSummary)],
            ['Tanggal Ekspor', $data['generatedAt']->format('d/m/Y H:i')],
            ['Total Surat', count($rows)],
            [],
        ];

        if (empty($rows)) {
            $rows[] = ['', 'Belum ada data surat keluar yang cocok dengan filter ini.'];
        }

        return [
            'filename'  => 'rekap-surat-keluar-'.$data['generatedAt']->format('Ymd-His').'.csv',
            'delimiter' => ';',
            'metaRows'  => $metaRows,
            'headers'   => $headers,
            'rows'      => $rows,
        ];
    }

    private function sanitizeCsvCell(string $value): string
    {
        $cleaned = preg_replace('/[\r\n]+/', ' ', trim($value)) ?? '';

        if ($cleaned !== '' && $cleaned !== '-' && in_array($cleaned[0], ['=', '+', '-', '@', "\t"], true)) {
            return "'".$cleaned;
        }

        return $cleaned;
    }

    public function summaryByLetterType(?int $periodId): Collection
    {
        $counts = OutgoingLetter::query()
            ->when($periodId !== null, fn (Builder $q) => $q->where('organizational_period_id', $periodId))
            ->select('letter_type_id', DB::raw('COUNT(*) as total'))
            ->groupBy('letter_type_id')
            ->pluck('total', 'letter_type_id');

        return LetterType::query()
            ->orderBy('id')
            ->get(['id', 'code', 'name', 'is_active'])
            ->filter(fn (LetterType $type) => $type->is_active || ((int) ($counts[$type->id] ?? 0)) > 0)
            ->values()
            ->map(function (LetterType $type) use ($counts): array {
                return [
                    'id'    => $type->id,
                    'code'  => $type->code,
                    'name'  => $type->name,
                    'total' => (int) ($counts[$type->id] ?? 0),
                ];
            });
    }

    private function baseQuery(array $filters, ?int $periodId): Builder
    {
        return OutgoingLetter::query()
            ->with([
                'letterType:id,code,name',
                'letterDestinationCode:id,code,name',
                'organizationalPeriod:id,name',
                'createdBy:id,name',
                'approvedBy:id,name',
            ])
            ->when($periodId !== null, fn (Builder $q) => $q->where('organizational_period_id', $periodId))
            ->when(! empty($filters['letter_type_id']), fn (Builder $q) => $q->where('letter_type_id', (int) $filters['letter_type_id']))
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['month']), fn (Builder $q) => $q->whereMonth('letter_date', (int) $filters['month']))
            ->when(! empty($filters['year']), fn (Builder $q) => $q->whereYear('letter_date', (int) $filters['year']))
            ->when(! empty($filters['search']), function (Builder $q) use ($filters): void {
                $term = trim((string) $filters['search']);
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('letter_number', 'like', "%{$term}%")
                        ->orWhere('subject', 'like', "%{$term}%")
                        ->orWhere('recipient_name', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('letter_date')
            ->orderByDesc('id');
    }

    private function filterLabels(array $filters, ?int $periodId): array
    {
        $labels = [];

        if ($periodId !== null) {
            $periodName = OrganizationalPeriod::whereKey($periodId)->value('name');
            if ($periodName) {
                $labels['Periode'] = $periodName;
            }
        }

        if (! empty($filters['month'])) {
            $labels['Bulan'] = self::MONTH_LABELS[(int) $filters['month']] ?? (string) $filters['month'];
        }

        if (! empty($filters['year'])) {
            $labels['Tahun'] = (string) $filters['year'];
        }

        if (! empty($filters['letter_type_id'])) {
            $type = LetterType::find((int) $filters['letter_type_id']);
            if ($type) {
                $labels['Jenis Surat'] = "{$type->code} - {$type->name}";
            }
        }

        if (! empty($filters['status'])) {
            $labels['Status'] = self::STATUS_LABELS[$filters['status']] ?? $filters['status'];
        }

        if (! empty($filters['search'])) {
            $labels['Kata Kunci'] = trim((string) $filters['search']);
        }

        return $labels;
    }
}
