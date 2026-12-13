<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Kegiatan\Http\Requests\StoreActivityEvaluationRequest;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivityEvaluation;
use Modules\SharedCore\Services\AuditLogService;

class ActivityEvaluationController extends Controller
{
    public function index(): View
    {
        $activities = Activity::query()
            ->whereIn('status', ['published', 'closed', 'completed'])
            ->with(['department', 'evaluation.evaluator'])
            ->withCount([
                'activeRegistrations',
                'activeRegistrations as present_registrations_count' => fn ($q) => $q->where('attendance_status', 'present'),
            ])
            ->orderByDesc('start_datetime')
            ->orderByDesc('id')
            ->paginate(15);

        return view('kegiatan.evaluations.index', compact('activities'));
    }

    public function edit(Activity $activity): View|RedirectResponse
    {
        if (in_array($activity->status, ['draft', 'cancelled'], true)) {
            return redirect()
                ->route('kegiatan.evaluations.index')
                ->withErrors(['evaluation' => 'Kegiatan berstatus Draf atau Dibatalkan tidak dapat dievaluasi.']);
        }

        $activity->load(['department', 'evaluation.evaluator'])
            ->loadCount([
                'activeRegistrations',
                'activeRegistrations as present_registrations_count' => fn ($q) => $q->where('attendance_status', 'present'),
            ]);

        return view('kegiatan.evaluations.edit', compact('activity'));
    }

    public function update(StoreActivityEvaluationRequest $request, Activity $activity): RedirectResponse
    {
        if (in_array($activity->status, ['draft', 'cancelled'], true)) {
            return redirect()
                ->route('kegiatan.evaluations.index')
                ->withErrors(['evaluation' => 'Kegiatan berstatus Draf atau Dibatalkan tidak dapat dievaluasi.']);
        }

        $validated = $request->validated();

        $evaluation = DB::transaction(function () use ($activity, $validated, $request): ActivityEvaluation {
            $record = ActivityEvaluation::updateOrCreate(
                ['activity_id' => $activity->id],
                [
                    'highlights'              => trim($validated['highlights']),
                    'organization_evaluation' => trim($validated['organization_evaluation']),
                    'participant_evaluation'  => trim($validated['participant_evaluation']),
                    'evaluated_by'            => $request->user()->id,
                ]
            );

            if ($activity->status !== 'completed') {
                $activity->update(['status' => 'completed']);
            }

            return $record;
        });

        AuditLogService::record(
            $request->user(),
            'evaluate',
            'Kegiatan',
            $activity,
            ['evaluation_id' => $evaluation->id]
        );

        return redirect()
            ->route('kegiatan.evaluations.index')
            ->with('success', "Evaluasi untuk kegiatan '{$activity->name}' berhasil disimpan dan status kegiatan diperbarui menjadi Selesai.");
    }
}