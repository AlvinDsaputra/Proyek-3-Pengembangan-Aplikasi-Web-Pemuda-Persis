<?php

namespace Modules\Kegiatan\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivityRegistration;
use Modules\Kegiatan\Models\ActivitySession;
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
        $statusCounts = $report === 'rpt-01'
            ? (clone $query)->reorder()->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status')
            : collect();
        $records = $export ? $query->get() : $query->paginate(20)->withQueryString();
        $summaries = collect();

        if ($report === 'rpt-02') {
            $summaries = $this->participations($filters)->whereIn('sessions.id', $records->pluck('id'))
                ->select('sessions.id as session_id', 'registrations.asal_pc_code', 'branches.name as branch_name')
                ->selectRaw('COUNT(*) as registered_count')
                ->selectRaw("SUM(CASE WHEN attendance.status = 'present' THEN 1 ELSE 0 END) as present_count")
                ->selectRaw("SUM(CASE WHEN attendance.status = 'absent' THEN 1 ELSE 0 END) as absent_count")
                ->selectRaw("SUM(CASE WHEN COALESCE(attendance.status, 'pending') = 'pending' THEN 1 ELSE 0 END) as pending_count")
                ->groupBy('sessions.id', 'registrations.asal_pc_code', 'branches.name')
                ->orderBy('registrations.asal_pc_code')->get()->groupBy('session_id');
        }

        return [
            'report' => $report, 'title' => self::TITLES[$report],
            'filters' => $filters, 'filterLabels' => $this->filterLabels($filters),
            'records' => $records, 'totalRecords' => $export ? $records->count() : $records->total(),
            'statusCounts' => $statusCounts, 'activeCount' => $statusCounts->get('registered', 0),
            'summaries' => $summaries, 'generatedAt' => now('Asia/Jakarta'),
        ];
    }

    private function query(string $report, array $filters): Builder|QueryBuilder
    {
        if ($report === 'rpt-01') {
            return ActivityRegistration::query()->with(['activity.department', 'branch'])
                ->when($filters['activity_id'] ?? null, fn (Builder $q, $id) => $q->where('activity_id', $id))
                ->when($filters['branch_code'] ?? null, fn (Builder $q, $code) => $q->where('asal_pc_code', $code))
                ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
                ->orderBy('name')->orderBy('activity_id')->orderBy('id');
        }

        if ($report === 'rpt-02') {
            return ActivitySession::query()->with(['activity.department', 'activity.evaluation'])
                ->when($filters['activity_id'] ?? null, fn (Builder $q, $id) => $q->where('activity_id', $id))
                ->when($filters['department_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('activity', fn (Builder $a) => $a->where('department_id', $id)))
                ->when($filters['date_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('start_datetime', '>=', $date))
                ->when($filters['date_to'] ?? null, fn (Builder $q, $date) => $q->whereDate('start_datetime', '<=', $date))
                ->orderByDesc('start_datetime')->orderBy('id');
        }

        return $this->participations($filters)
            ->select([
                'registrations.name', 'registrations.npa', 'registrations.asal_pc_code',
                'branches.name as branch_name', 'activities.name as activity_name',
                'sessions.name as session_name', 'sessions.start_datetime', 'sessions.mode',
            ])
            ->selectRaw("COALESCE(attendance.status, 'pending') as attendance_status")
            ->when($filters['member'] ?? null, fn (QueryBuilder $q, $member) => $q->where(
                fn (QueryBuilder $names) => $names->where('registrations.name', 'like', '%'.trim($member).'%')
                    ->orWhere('registrations.npa', 'like', '%'.trim($member).'%')
            ))
            ->orderBy('registrations.name')->orderBy('registrations.id')->orderBy('sessions.start_datetime')->orderBy('sessions.id');
    }

    private function participations(array $filters): QueryBuilder
    {
        return DB::table('activity_registrations as registrations')
            ->join('activities', 'activities.id', '=', 'registrations.activity_id')
            ->join('activity_sessions as sessions', 'sessions.activity_id', '=', 'activities.id')
            ->leftJoin('activity_session_attendances as attendance', function ($join): void {
                $join->on('attendance.activity_session_id', '=', 'sessions.id')
                    ->on('attendance.activity_registration_id', '=', 'registrations.id');
            })
            ->leftJoin('provincial_branches as branches', 'branches.code', '=', 'registrations.asal_pc_code')
            ->where('registrations.status', 'registered')
            ->when($filters['branch_code'] ?? null, fn (QueryBuilder $q, $code) => $q->where('registrations.asal_pc_code', $code))
            ->when($filters['activity_id'] ?? null, fn (QueryBuilder $q, $id) => $q->where('activities.id', $id))
            ->when($filters['department_id'] ?? null, fn (QueryBuilder $q, $id) => $q->where('activities.department_id', $id))
            ->when($filters['date_from'] ?? null, fn (QueryBuilder $q, $date) => $q->whereDate('sessions.start_datetime', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (QueryBuilder $q, $date) => $q->whereDate('sessions.start_datetime', '<=', $date));
    }

    private function filterLabels(array $filters): array
    {
        $labels = [];
        foreach (array_filter($filters, fn ($value) => $value !== null && $value !== '') as $key => $value) {
            [$label, $display] = match ($key) {
                'activity_id' => ['Kegiatan', Activity::find($value)?->name],
                'department_id' => ['Bidang', Department::find($value)?->name],
                'branch_code' => ['Asal PC', ProvincialBranch::find($value)?->name],
                'status' => ['Status', (new ActivityRegistration(['status' => $value]))->statusLabel()],
                'member' => ['Nama / NPA', $value],
                'date_from' => ['Tanggal sesi awal', $value],
                'date_to' => ['Tanggal sesi akhir', $value],
            };
            $labels[$label] = $display;
        }

        return $labels;
    }
}
