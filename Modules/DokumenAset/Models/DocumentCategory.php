<?php

namespace Modules\DokumenAset\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentCategory extends MOdel{
    protected $fillable = ['name'];

    public function documents(): HasMany{
        return $this->hasMany(Document::class);
    }
}
