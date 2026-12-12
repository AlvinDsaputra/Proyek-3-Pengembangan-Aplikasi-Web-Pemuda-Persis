<?php

namespace Modules\SharedCore\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\SharedCore\Http\Requests\UpdateOrganizationProfileRequest;
use Modules\SharedCore\Models\OrganizationProfile;
use Modules\SharedCore\Services\OrganizationProfileService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class OrganizationProfileController extends Controller
{
    public function __construct(
        private readonly OrganizationProfileService $profileService,
    ) {}

    public function edit(): View
    {
        $profile = $this->profileService->getOrDefault();
        $hasStamp = $profile->exists && $profile->existsStampInStorage();
        $stampUrl = $hasStamp
            ? route('admin.org-profile.stamp.preview', [
                'v' => $profile->updated_at?->timestamp ?? $profile->id,
            ])
            : null;

        return view('shared-core::org-profile.edit', [
            'profile'  => $profile,
            'hasStamp' => $hasStamp,
            'stampUrl' => $stampUrl,
        ]);
    }

    public function update(UpdateOrganizationProfileRequest $request): RedirectResponse
    {
        try {
            $this->profileService->updateProfile(
                $request->user(),
                $request->safe()->except('stamp'),
                $request->file('stamp'),
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.org-profile.edit')
                ->with('error', 'Terjadi kendala saat menyimpan profil dan cap organisasi. Silakan coba lagi.');
        }

        $message = $request->hasFile('stamp')
            ? 'Profil dan cap organisasi berhasil diperbarui.'
            : 'Profil organisasi berhasil diperbarui.';

        return redirect()
            ->route('admin.org-profile.edit')
            ->with('success', $message);
    }

    public function previewStamp(): StreamedResponse|BinaryFileResponse
    {
        $profile = OrganizationProfile::current();

        if (! $profile || ! $profile->existsStampInStorage()) {
            abort(404);
        }

        return Storage::disk('local')->response(
            $profile->stamp_path,
            'cap-organisasi.png',
            [
                'Content-Type'           => 'image/png',
                'Cache-Control'          => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function destroyStamp(Request $request): RedirectResponse
    {
        $removed = $this->profileService->removeStamp($request->user());

        if (! $removed) {
            return redirect()
                ->route('admin.org-profile.edit')
                ->with('error', 'Belum ada cap organisasi aktif yang dapat dinonaktifkan.');
        }

        return redirect()
            ->route('admin.org-profile.edit')
            ->with('success', 'Cap organisasi berhasil dinonaktifkan.');
    }
}
