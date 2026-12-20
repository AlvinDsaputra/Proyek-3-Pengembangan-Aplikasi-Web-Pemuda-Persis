<?php

namespace Modules\Kegiatan\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        if ($report === 'rpt-01') {
            return $this->generateRpt01($filters, $export);
        }

        $query = $this->query($report, $filters);
        $statusCounts = collect();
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
            'filters' => $filters, 'filterLabels' => $this->filterLabels($filters, $report),
            'records' => $records, 'totalRecords' => $export ? $records->count() : $records->total(),
            'statusCounts' => $statusCounts, 'activeCount' => $statusCounts->get('registered', 0),
            'summaries' => $summaries, 'generatedAt' => now('Asia/Jakarta'), 'export' => $export,
        ];
    }

    private function generateRpt01(array $filters, bool $export): array
    {
        $statusCounts = $this->rpt01RegistrationQuery($filters)
            ->reorder()
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summaryQuery = $this->rpt01SummaryQuery($filters);

        if ($export) {
            $activitySummaries = $summaryQuery
                ->with(['registrations' => fn (Relation $query) => $this->applyRpt01RegistrationFilters($query, $filters)
                    ->with('branch')
                    ->orderBy('name')
                    ->orderBy('id')])
                ->get();
            $selectedActivity = null;
            $records = $activitySummaries->flatMap(fn (Activity $activity) => $activity->registrations);
            $totalActivities = $activitySummaries->count();
        } elseif ($filters['activity_id'] ?? null) {
            $selectedActivity = Activity::query()->with('department')->find($filters['activity_id']);
            $records = $this->rpt01RegistrationQuery($filters)
                ->with('branch')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString();
            $activitySummaries = collect();
            $totalActivities = $selectedActivity ? 1 : 0;
        } else {
            $activitySummaries = $summaryQuery->paginate(10)->withQueryString();
            $selectedActivity = null;
            $records = collect();
            $totalActivities = $activitySummaries->total();
        }

        return [
            'report' => 'rpt-01',
            'title' => self::TITLES['rpt-01'],
            'filters' => $filters,
            'filterLabels' => $this->filterLabels($filters, 'rpt-01'),
            'records' => $records,
            'activitySummaries' => $activitySummaries,
            'selectedActivity' => $selectedActivity,
            'totalRecords' => (int) $statusCounts->sum(),
            'totalActivities' => $totalActivities,
            'statusCounts' => $statusCounts,
            'activeCount' => (int) $statusCounts->get('registered', 0),
            'summaries' => collect(),
            'generatedAt' => now('Asia/Jakarta'),
            'export' => $export,
        ];
    }

    private function rpt01RegistrationQuery(array $filters): Builder
    {
        return ActivityRegistration::query()
            ->when($filters['activity_id'] ?? null, fn (Builder $query, $id) => $query->where('activity_id', $id))
            ->when($filters['branch_code'] ?? null, fn (Builder $query, $code) => $query->where('asal_pc_code', $code))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $date) => $query->whereHas('activity', fn (Builder $activity) => $activity->whereDate('start_datetime', '>=', $date)))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $date) => $query->whereHas('activity', fn (Builder $activity) => $activity->whereDate('start_datetime', '<=', $date)));
    }

    private function rpt01SummaryQuery(array $filters): Builder
    {
        return Activity::query()
            ->with('department')
            ->whereHas('registrations', fn (Builder $query) => $this->applyRpt01RegistrationFilters($query, $filters))
            ->when($filters['activity_id'] ?? null, fn (Builder $query, $id) => $query->whereKey($id))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $date) => $query->whereDate('start_datetime', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $date) => $query->whereDate('start_datetime', '<=', $date))
            ->withCount([
                'registrations as registered_count' => fn (Builder $query) => $this->applyRpt01RegistrationFilters($query, $filters)->where('status', 'registered'),
                'registrations as waitlisted_count' => fn (Builder $query) => $this->applyRpt01RegistrationFilters($query, $filters)->where('status', 'waitlisted'),
                'registrations as cancelled_count' => fn (Builder $query) => $this->applyRpt01RegistrationFilters($query, $filters)->where('status', 'cancelled'),
                'registrations as total_registrations_count' => fn (Builder $query) => $this->applyRpt01RegistrationFilters($query, $filters),
            ])
            ->orderByDesc('start_datetime')
            ->orderBy('name');
    }

    private function applyRpt01RegistrationFilters(Builder|Relation $query, array $filters): Builder|Relation
    {
        return $query
            ->when($filters['activity_id'] ?? null, fn (Builder $query, $id) => $query->where('activity_id', $id))
            ->when($filters['branch_code'] ?? null, fn (Builder $query, $code) => $query->where('asal_pc_code', $code))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status));
    }

    private function query(string $report, array $filters): Builder|QueryBuilder
    {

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

    private function filterLabels(array $filters, string $report): array
    {
        $labels = [];
        foreach (array_filter($filters, fn ($value) => $value !== null && $value !== '') as $key => $value) {
            [$label, $display] = match ($key) {
                'activity_id' => ['Kegiatan', Activity::find($value)?->name],
                'department_id' => ['Bidang', Department::find($value)?->name],
                'branch_code' => ['Asal PC', ProvincialBranch::find($value)?->name],
                'status' => ['Status', (new ActivityRegistration(['status' => $value]))->statusLabel()],
                'member' => ['Nama / NPA', $value],
                'date_from' => [$report === 'rpt-01' ? 'Tanggal kegiatan mulai' : 'Tanggal sesi awal', CarbonImmutable::parse($value)->format('d/m/Y')],
                'date_to' => [$report === 'rpt-01' ? 'Tanggal kegiatan sampai' : 'Tanggal sesi akhir', CarbonImmutable::parse($value)->format('d/m/Y')],
            };
            $labels[$label] = $display;
        }

        return $labels;
    }
}
