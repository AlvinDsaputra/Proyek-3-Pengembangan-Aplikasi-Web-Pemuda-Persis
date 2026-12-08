<?php

namespace Modules\Kegiatan\Services;

use Illuminate\Database\Eloquent\Builder;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivityRegistration;
use Modules\Kegiatan\Models\Department;
use Modules\SharedCore\Models\ProvincialBranch;

class ActivityReportService
{
    public const TITLES = [
        'rpt-01' => 'Rekapitulasi Pendaftar Sementara',
        'rpt-02' => 'Rekapitulasi Kehadiran dan Evaluasi Kegiatan',
        'rpt-03' => 'Histori Keikutsertaan Anggota',
    ];

    public function generate(string $report, array $filters, bool $export = false): array
    {
        $query = $this->query($report, $filters);
        $activeCount = $report === 'rpt-01' ? (clone $query)->active()->count() : null;
        $records = $export ? $query->get() : $query->paginate(20)->withQueryString();
        $summaries = collect();

        if ($report === 'rpt-02') {
            $summaries = ActivityRegistration::query()
                ->active()
                ->whereIn('activity_id', $records->pluck('id'))
                ->when($filters['branch_code'] ?? null, fn (Builder $q, string $code) => $q->where('asal_pc_code', $code))
                ->with('branch')
                ->select('activity_id', 'asal_pc_code')
                ->selectRaw("SUM(CASE WHEN registration_source = 'online' THEN 1 ELSE 0 END) as online_count")
                ->selectRaw("SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present_count")
                ->selectRaw("SUM(CASE WHEN attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count")
                ->selectRaw("SUM(CASE WHEN attendance_status = 'pending' THEN 1 ELSE 0 END) as pending_count")
                ->groupBy('activity_id', 'asal_pc_code')
                ->orderBy('asal_pc_code')
                ->get()->groupBy('activity_id');
        }

        return [
            'report' => $report,
            'title' => self::TITLES[$report],
            'filters' => $filters,
            'filterLabels' => $this->filterLabels($filters),
            'records' => $records,
            'totalRecords' => $export ? $records->count() : $records->total(),
            'activeCount' => $activeCount,
            'summaries' => $summaries,
            'generatedAt' => now()->timezone('Asia/Jakarta'),
        ];
    }

    private function query(string $report, array $filters): Builder
    {
        if ($report === 'rpt-02') {
            return $this->filterActivities(Activity::query(), $filters)
                ->with(['department', 'evaluation'])
                ->orderByDesc('start_datetime')->orderBy('id');
        }

        $query = ActivityRegistration::query()->with(['activity.department', 'branch'])
            ->when($filters['branch_code'] ?? null, fn (Builder $q, string $code) => $q->where('asal_pc_code', $code))
            ->whereHas('activity', fn (Builder $q) => $this->filterActivities($q, $filters));

        if ($report === 'rpt-01') {
            $query->where('registration_source', 'online')
                ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status));
        } else {
            $query->active()->where('attendance_status', 'present')
                ->when($filters['member'] ?? null, function (Builder $q, string $member): void {
                    $q->where(fn (Builder $names) => $names
                        ->where('name', 'like', '%'.trim($member).'%')
                        ->orWhere('npa', 'like', '%'.trim($member).'%'));
                });
        }

        return $query->orderBy('name')->orderBy('activity_id')->orderBy('id');
    }

    private function filterActivities(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['activity_id'] ?? null, fn (Builder $q, $id) => $q->where('activities.id', $id))
            ->when($filters['department_id'] ?? null, fn (Builder $q, $id) => $q->where('department_id', $id))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('start_datetime', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('start_datetime', '<=', $date));
    }

    private function filterLabels(array $filters): array
    {
        $labels = [];
        foreach (array_filter($filters, fn ($value) => $value !== null && $value !== '') as $key => $value) {
            [$label, $display] = match ($key) {
                'activity_id' => ['Kegiatan', Activity::find($value)?->name],
                'department_id' => ['Bidang', Department::find($value)?->name],
                'branch_code' => ['Asal PC', ProvincialBranch::find($value)?->name],
                'status' => ['Status', $value === 'registered' ? 'Terdaftar' : 'Dibatalkan'],
                'member' => ['Nama / NPA', $value],
                'date_from' => ['Tanggal awal', $value],
                'date_to' => ['Tanggal akhir', $value],
            };
            $labels[$label] = $display;
        }

        return $labels;
    }
}
