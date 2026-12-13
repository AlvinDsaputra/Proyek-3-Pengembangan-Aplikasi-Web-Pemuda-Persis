<?php

namespace Modules\SharedCore\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditLogService
{
    public static function record(
        User $user,
        string $action,
        string $module,
        ?Model $subject = null,
        ?array $changes = null
    ): void {
        $subjectType = $subject ? get_class($subject) : User::class;
        $subjectId = (int) ($subject?->getKey() ?? $user->id);
        $ipAddress = request()?->ip();

        try {
            DB::table('audit_logs')->insert([
                'module'       => $module,
                'action'       => $action,
                'subject_type' => $subjectType,
                'subject_id'   => $subjectId,
                'actor_id'     => $user->id,
                'old_values'   => isset($changes['before']) ? json_encode($changes['before']) : null,
                'new_values'   => isset($changes['after']) ? json_encode($changes['after']) : null,
                'ip_address'   => $ipAddress,
                'created_at'   => now(),
            ]);
        } catch (Throwable) {
            // Tetap catat ke log harian jika tabel audit belum tersedia pada lingkungan tertentu.
        }

        Log::channel('daily')->info('[AUDIT]', [
            'user_id'      => $user->id,
            'user_name'    => $user->name,
            'action'       => $action,
            'module'       => $module,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id'   => $subject?->getKey(),
            'changes'      => $changes,
            'ip'           => $ipAddress,
        ]);
    }
}
