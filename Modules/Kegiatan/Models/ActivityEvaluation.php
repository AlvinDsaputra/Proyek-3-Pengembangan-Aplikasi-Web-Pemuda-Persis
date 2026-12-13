<?php

namespace Modules\Kegiatan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityEvaluation extends Model
{
    protected $fillable = [
        'activity_id', 'highlights', 'organization_evaluation',
        'participant_evaluation', 'evaluated_by',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}
