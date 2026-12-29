<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Modules\SharedCore\Models\ProvincialBranch;
use Modules\SharedCore\Models\Role;
use Modules\SharedCore\Models\SignatureImage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'npa',
        'asal_pc_code',
        'profile_photo_path',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot(['period_id', 'assigned_by', 'assigned_at']);
    }

    public function provincialBranch(): BelongsTo
    {
        return $this->belongsTo(ProvincialBranch::class, 'asal_pc_code', 'code');
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('slug', $slug)->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('superadmin');
    }

    public function hasPermission(string $permissionSlug): bool
    {
        return $this->roles()
            ->whereHas('permissions', fn ($q) => $q->where('slug', $permissionSlug))
            ->exists();
    }

    public function signatureImages(): HasMany
    {
        return $this->hasMany(SignatureImage::class);
    }

    public function activeSignature(): HasOne
    {
        return $this->hasOne(SignatureImage::class)
            ->where('is_active', true)
            ->latest('id');
    }

    public function hasActiveSignature(): bool
    {
        return $this->activeSignature()->exists();
    }

    public function isMemberOnly(): bool
    {
        return $this->hasRole('anggota')
            && ! $this->roles()
                ->whereIn('slug', ['superadmin', 'ketua', 'sekretaris', 'bidang_administrasi'])
                ->exists();
    }

    public function hasProfilePhoto(): bool
    {
        if (blank($this->profile_photo_path)) {
            return false;
        }

        if (str_contains($this->profile_photo_path, '..') || str_contains($this->profile_photo_path, "\0")) {
            return false;
        }

        return Storage::disk('local')->exists($this->profile_photo_path);
    }

    public function avatarUrl(): string
    {
        if ($this->hasProfilePhoto()) {
            return route('profile.photo', [
                'v' => $this->updated_at?->timestamp ?? $this->id,
            ]);
        }

        return asset('images/avatar-pemuda-persis.png');
    }
}
