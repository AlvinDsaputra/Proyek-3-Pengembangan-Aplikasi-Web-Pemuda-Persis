<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\SharedCore\Models\ProvincialBranch;
use Modules\SharedCore\Services\AuditLogService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->load(['roles', 'provincialBranch']);

        return view('profile.edit', [
            'user'         => $user,
            'branches'     => ProvincialBranch::query()->orderBy('name')->get(),
            'isMemberOnly' => $user->isMemberOnly(),
            'userRole'     => $user->roles->first(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $before = [
            'name'         => $user->name,
            'email'        => $user->email,
            'npa'          => $user->npa,
            'asal_pc_code' => $user->asal_pc_code,
            'has_photo'    => filled($user->profile_photo_path),
        ];

        $attributes = [
            'name'  => $validated['name'],
            'email' => $validated['email'],
        ];

        if (array_key_exists('npa', $validated)) {
            $attributes['npa'] = $validated['npa'];
        }

        if (array_key_exists('asal_pc_code', $validated)) {
            $attributes['asal_pc_code'] = $validated['asal_pc_code'];
        }

        $user->fill($attributes);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $oldPhotoPath = $user->profile_photo_path;
        $newPhotoPath = null;

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $realPath = $file->getRealPath() ?: $file->getPathname();
            $imageInfo = is_string($realPath) && $realPath !== '' ? @getimagesize($realPath) : false;

            $extension = match ($imageInfo[2] ?? null) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG  => 'png',
                IMAGETYPE_WEBP => 'webp',
                default        => strtolower($file->extension() ?: 'jpg'),
            };

            $filename = Str::uuid()->toString() . '.' . $extension;
            $storedPath = Storage::disk('local')->putFileAs("profile-photos/{$user->id}", $file, $filename);

            if ($storedPath === false) {
                return Redirect::route('profile.edit')
                    ->with('error', 'Terjadi kendala saat menyimpan foto profil. Silakan coba lagi.');
            }

            $newPhotoPath = $storedPath;
            $user->profile_photo_path = $storedPath;
        }

        try {
            $user->save();
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null && Storage::disk('local')->exists($newPhotoPath)) {
                Storage::disk('local')->delete($newPhotoPath);
            }

            report($exception);

            return Redirect::route('profile.edit')
                ->with('error', 'Terjadi kendala saat menyimpan perubahan profil. Silakan coba lagi.');
        }

        if (
            $newPhotoPath !== null
            && filled($oldPhotoPath)
            && $oldPhotoPath !== $newPhotoPath
            && $this->isOwnedPhotoPath($user->id, $oldPhotoPath)
            && Storage::disk('local')->exists($oldPhotoPath)
        ) {
            Storage::disk('local')->delete($oldPhotoPath);
        }

        if (class_exists(AuditLogService::class)) {
            $after = [
                'name'         => $user->name,
                'email'        => $user->email,
                'npa'          => $user->npa,
                'asal_pc_code' => $user->asal_pc_code,
                'has_photo'    => filled($user->profile_photo_path),
            ];

            if ($before !== $after || $newPhotoPath !== null) {
                AuditLogService::record($user, 'profile.updated', 'shared_core', $user, [
                    'before' => $before,
                    'after'  => $after,
                ]);
            }
        }

        $redirect = Redirect::route('profile.edit')->with('status', 'profile-updated');

        if ($newPhotoPath !== null) {
            $redirect->with('photo_updated', true);
        }

        return $redirect;
    }

    public function photo(Request $request): StreamedResponse|BinaryFileResponse
    {
        $user = $request->user();
        $path = $user->profile_photo_path;

        if (! filled($path) || ! $this->isOwnedPhotoPath($user->id, $path)) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mimeType = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            default       => null,
        };

        if ($mimeType === null) {
            abort(404);
        }

        return Storage::disk('local')->response(
            $path,
            'profile-photo.' . ($extension === 'jpeg' ? 'jpg' : $extension),
            [
                'Content-Type'           => $mimeType,
                'Cache-Control'          => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $path = $user->profile_photo_path;
        $hadPhoto = filled($path);

        if ($hadPhoto && $this->isOwnedPhotoPath($user->id, $path) && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }

        if ($hadPhoto) {
            $user->profile_photo_path = null;
            $user->save();

            if (class_exists(AuditLogService::class)) {
                AuditLogService::record($user, 'profile.photo_deleted', 'shared_core', $user, [
                    'before' => ['has_photo' => true],
                    'after'  => ['has_photo' => false],
                ]);
            }
        }

        return Redirect::route('profile.edit')->with('status', 'photo-deleted');
    }

    private function isOwnedPhotoPath(int $userId, string $path): bool
    {
        if (str_contains($path, '..') || str_contains($path, "\0")) {
            return false;
        }

        return str_starts_with($path, "profile-photos/{$userId}/");
    }
}
