<?php

namespace Modules\DokumenAset\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetType extends Model
{
    protected $table = 'asset_types';

    protected $fillable = ['name'];

    public function assets(): HasMany
    {
        return $this->hasMany(Aset::class, 'asset_type_id');
    }
}
