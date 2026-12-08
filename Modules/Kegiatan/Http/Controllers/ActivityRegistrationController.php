<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Services\ActivityRegistrationService;

class ActivityRegistrationController extends Controller
{
    public function store(Request $request, Activity $activity, ActivityRegistrationService $service): RedirectResponse
    {
        $service->register($activity, $request->user());

        return to_route('kegiatan.show', $activity->id)
            ->with('success', 'Pendaftaran berhasil. Anda terdaftar sebagai peserta kegiatan ini.');
    }
}
