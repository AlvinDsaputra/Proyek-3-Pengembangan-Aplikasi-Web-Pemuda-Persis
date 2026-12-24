<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Kegiatan\Models\Activity;

class ActivityMonitoringController extends Controller
{
    private const STATUSES = ['draft', 'published', 'closed', 'completed', 'cancelled'];

    public function index(Request $request): View
    {
        Gate::authorize('kegiatan-monitor');

        $status = $request->string('status')->toString();
        $status = in_array($status, self::STATUSES, true) ? $status : null;
        $search = trim($request->string('search')->toString());

        $activities = Activity::query()
            ->with(['department', 'sessions', 'evaluation.evaluator'])
            ->withCount('activeRegistrations')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhere('speaker_name', 'like', "%{$search}%");
                });
            })
            ->when($status !== null, fn (Builder $query): Builder => $query->where('status', $status))
            ->orderByDesc('start_datetime')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('kegiatan.monitoring.index', [
            'activities' => $activities,
            'status' => $status,
            'search' => $search,
            'statuses' => self::STATUSES,
        ]);
    }
}
