<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentHistory extends Model{
    protected $fillable = ['document_id', 'user_id', 'action', 'description'];

    public function document(): BelongsTo{
        return $this->belongsTo(Document::class);
    }
    public function user(): BelongsTo{
        return $this->belongsTo(User::class);
    }
}
