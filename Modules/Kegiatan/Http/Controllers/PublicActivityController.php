<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\Department;

class PublicActivityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isMineView = $user !== null && $request->query('view') === 'mine';

        $query = Activity::query()
            ->with(['department', 'sessions'])
            ->withCount('activeRegistrations');

        if ($isMineView) {
            $query
                ->where('status', '!=', 'draft')
                ->whereHas('registrations', fn (Builder $registrations): Builder => $registrations
                    ->where('user_id', $user->id)
                    ->whereIn('status', ['registered', 'waitlisted']))
                ->with(['registrations' => fn ($registrations) => $registrations->where('user_id', $user->id)]);

            $today = now('Asia/Jakarta')->startOfDay()->format('Y-m-d H:i:s');
            $query
                ->orderByRaw('CASE WHEN start_datetime >= ? THEN 0 ELSE 1 END', [$today])
                ->orderByRaw('CASE WHEN start_datetime >= ? THEN start_datetime END', [$today])
                ->orderByDesc('start_datetime');
        } else {
            $query->registrationOpen()->orderBy('start_datetime');
        }

        $activities = $query
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->string('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhere('speaker_name', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('department'), function ($query) use ($request) {
                $query->where('department_id', $request->integer('department'));
            })
            ->paginate(9)
            ->withQueryString();

        $departments = Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('kegiatan.index', compact('activities', 'departments', 'isMineView'));
    }

    public function registrationLogin(Request $request, Activity $activity): RedirectResponse
    {
        abort_unless($activity->status === 'published', 404);

        if ($request->user()) {
            return to_route('kegiatan.show', $activity->id);
        }

        return redirect()->guest(route('login'));
    }

    public function show(Request $request, int $id): View
    {
        $activity = Activity::query()
            ->where('status', '!=', 'draft')
            ->with(['department', 'sessions'])
            ->withCount('activeRegistrations')
            ->findOrFail($id);

        $registration = $request->user()
            ? $activity->registrations()->with('attendances')->where('user_id', $request->user()->id)->first()
            : null;

        return view('kegiatan.show', compact('activity', 'registration'));
    }
}
