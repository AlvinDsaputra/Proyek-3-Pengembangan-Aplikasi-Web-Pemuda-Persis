<?php

namespace Modules\SharedCore\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\SharedCore\Models\OrganizationProfile;
use RuntimeException;
use Throwable;

class OrganizationProfileService
{
    public function getOrDefault(): OrganizationProfile
    {
        return OrganizationProfile::current() ?? new OrganizationProfile([
            'org_name' => 'PD Pemuda Persis Kabupaten Bandung',
        ]);
    }

    public function updateProfile(User $actor, array $data, ?UploadedFile $stampFile = null): OrganizationProfile
    {
        $storedPath = null;

        if ($stampFile !== null) {
            $filename = Str::uuid()->toString().'.png';
            $storedPath = $stampFile->storeAs('stamps', $filename, 'local');

            if ($storedPath === false) {
                throw new RuntimeException('Gagal menyimpan berkas cap organisasi ke storage privat.');
            }
        }

        try {
            $result = DB::transaction(function () use ($actor, $data, $storedPath): array {
                $profile = OrganizationProfile::query()->lockForUpdate()->orderBy('id')->first();

                $before = $profile ? [
                    'org_name'   => $profile->org_name,
                    'address'    => $profile->address,
                    'phone'      => $profile->phone,
                    'email'      => $profile->email,
                    'has_stamp'  => filled($profile->stamp_path),
                ] : null;

                $payload = [
                    'org_name'   => trim($data['org_name']),
                    'address'    => filled($data['address'] ?? null) ? trim($data['address']) : null,
                    'phone'      => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
                    'email'      => filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null,
                    'updated_by' => $actor->id,
                    'updated_at' => now(),
                ];

                if ($storedPath !== null) {
                    $payload['stamp_path'] = $storedPath;
                }

                if ($profile) {
                    $profile->update($payload);
                } else {
                    $profile = OrganizationProfile::create($payload);
                }

                return [$profile->fresh(), $before];
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        [$profile, $before] = $result;

        AuditLogService::record(
            $actor,
            $storedPath !== null ? 'updated_org_profile_with_stamp' : 'updated_org_profile',
            'SharedCore',
            $profile,
            [
                'before' => $before,
                'after'  => [
                    'org_name'  => $profile->org_name,
                    'address'   => $profile->address,
                    'phone'     => $profile->phone,
                    'email'     => $profile->email,
                    'has_stamp' => filled($profile->stamp_path),
                ],
            ]
        );

        return $profile;
    }

    public function removeStamp(User $actor): bool
    {
        $removed = DB::transaction(function () use ($actor): ?OrganizationProfile {
            $profile = OrganizationProfile::query()->lockForUpdate()->orderBy('id')->first();

            if (! $profile || blank($profile->stamp_path)) {
                return null;
            }

            $profile->update([
                'stamp_path' => null,
                'updated_by' => $actor->id,
                'updated_at' => now(),
            ]);

            return $profile->fresh();
        });

        if (! $removed) {
            return false;
        }

        AuditLogService::record(
            $actor,
            'removed_org_stamp',
            'SharedCore',
            $removed,
            [
                'before' => ['has_stamp' => true],
                'after'  => ['has_stamp' => false],
            ]
        );

        return true;
    }

    public function getStampDataUri(): ?string
    {
        $profile = OrganizationProfile::current();

        if (! $profile || ! $profile->existsStampInStorage()) {
            return null;
        }

        $contents = Storage::disk('local')->get($profile->stamp_path);

        return $contents !== null
            ? 'data:image/png;base64,'.base64_encode($contents)
            : null;
    }
}
