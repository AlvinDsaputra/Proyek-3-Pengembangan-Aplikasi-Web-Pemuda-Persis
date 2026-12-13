<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Kegiatan\Http\Requests\SaveActivityAttendanceRequest;
use Modules\Kegiatan\Models\ActivitySession;
use Modules\Kegiatan\Services\ActivityAttendanceService;

class ActivityAttendanceController extends Controller
{
    public function index(): View
    {
        $sessions = ActivitySession::query()->whereHas('activity', fn ($q) => $q->whereIn('status', ['published', 'closed', 'completed']))
            ->with('activity.department')->orderByDesc('start_datetime')->orderByDesc('id')->paginate(20);

        return view('kegiatan.attendance.index', compact('sessions'));
    }

    public function edit(ActivitySession $session): View
    {
        $session->load('activity');
        abort_if(in_array($session->activity->status, ['draft', 'cancelled'], true), 404);
        $registrations = $session->activity->activeRegistrations()->with([
            'branch', 'attendances' => fn ($q) => $q->where('activity_session_id', $session->id)->with('recorder'),
        ])->orderBy('name')->orderBy('id')->paginate(50);

        return view('kegiatan.attendance.edit', compact('session', 'registrations'));
    }

    public function update(SaveActivityAttendanceRequest $request, ActivitySession $session, ActivityAttendanceService $service): RedirectResponse
    {
        $service->save($session, $request->user(), $request->validated());

        return to_route('kegiatan.attendance.edit', ['session' => $session->id, 'page' => max(1, $request->integer('page', 1))])
            ->with('success', 'Presensi sesi dan catatan pengecualian berhasil disimpan.');
    }
}

