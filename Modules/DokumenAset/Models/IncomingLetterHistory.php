<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncomingLetterHistory extends Model
{
    protected $table = 'incoming_letter_histories';

    protected $fillable = ['incoming_letter_id', 'user_id', 'action', 'description'];

    public function letter(): BelongsTo
    {
        return $this->belongsTo(IncomingLetter::class, 'incoming_letter_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}