<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Kegiatan\Http\Requests\ActivityReportRequest;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\Department;
use Modules\Kegiatan\Services\ActivityReportService;
use Modules\SharedCore\Models\ProvincialBranch;
use Symfony\Component\HttpFoundation\Response;

class ActivityReportController extends Controller
{
    public function index(): RedirectResponse
    {
        Gate::authorize('kegiatan-report');

        return to_route('kegiatan.reports.show', Gate::allows('kegiatan-report', 'rpt-01') ? 'rpt-01' : 'rpt-02');
    }

    public function show(ActivityReportRequest $request, string $report, ActivityReportService $service): View
    {
        return view('kegiatan.reports.index', $service->generate($report, $request->validated()) + [
            'reportTitles' => ActivityReportService::TITLES,
            'activities' => Activity::query()->orderByDesc('start_datetime')->get(['id', 'name']),
            'departments' => Department::query()->orderBy('name')->get(),
            'branches' => ProvincialBranch::query()->orderBy('name')->get(),
        ]);
    }

    public function download(ActivityReportRequest $request, string $report, ActivityReportService $service): Response
    {
        $data = $service->generate($report, $request->validated(), true);

        return Pdf::loadView('kegiatan.reports.pdf', $data)
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false)
            ->download(Str::slug($data['title']).'-'.$data['generatedAt']->format('Ymd-His').'.pdf')
            ->header('Cache-Control', 'private, no-store');
    }
}
