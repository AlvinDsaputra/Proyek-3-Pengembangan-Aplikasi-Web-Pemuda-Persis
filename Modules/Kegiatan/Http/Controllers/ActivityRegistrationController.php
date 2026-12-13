<?php

namespace Modules\Kegiatan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Services\ActivityRegistrationService;

class ActivityRegistrationController extends Controller
{
    public function store(Request $request, Activity $activity, ActivityRegistrationService $service): RedirectResponse
    {
        Gate::authorize('kegiatan-register');
        $request->validate(['registration_source' => ['prohibited']]);
        $registration = $service->register($activity, $request->user());

        return to_route('kegiatan.show', $activity->id)->with('success', $registration->status === 'waitlisted'
            ? 'Anda masuk daftar tunggu. Jika ada kursi tersedia, peserta dipromosikan otomatis sesuai urutan.'
            : 'Pendaftaran berhasil. Anda terdaftar sebagai peserta kegiatan.');
    }

    public function cancel(Request $request, Activity $activity, ActivityRegistrationService $service): RedirectResponse
    {
        Gate::authorize('kegiatan-register');
        $data = $request->validate(['cancellation_reason' => ['required', 'string', 'max:2000']]);
        $service->cancel($activity, $request->user(), $data['cancellation_reason']);

        return to_route('kegiatan.show', $activity->id)->with('success', 'Pendaftaran Anda telah dibatalkan.');
    }
}
