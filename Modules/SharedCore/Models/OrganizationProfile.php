<?php

namespace Modules\SharedCore\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class OrganizationProfile extends Model
{
    public $timestamps = false;

    protected $table = 'organization_profiles';

    protected $fillable = [
        'org_name',
        'address',
        'phone',
        'email',
        'logo_path',
        'stamp_path',
        'updated_by',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function current(): ?self
    {
        return static::query()->orderBy('id')->first();
    }

    public function existsStampInStorage(): bool
    {
        return filled($this->stamp_path) && Storage::disk('local')->exists($this->stamp_path);
    }

    public function absoluteStampPath(): ?string
    {
        if (! $this->existsStampInStorage()) {
            return null;
        }

        return Storage::disk('local')->path($this->stamp_path);
    }
}
