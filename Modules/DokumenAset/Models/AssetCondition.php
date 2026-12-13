<?php

namespace Modules\DokumenAset\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetCondition extends Model
{
    protected $table = 'asset_conditions';

    protected $fillable = ['name'];

    public function assets(): HasMany
    {
        return $this->hasMany(Aset::class, 'asset_condition_id');
    }
}
