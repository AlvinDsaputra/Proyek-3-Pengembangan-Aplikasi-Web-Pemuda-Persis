<?php

namespace Modules\SharedCore\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class NotificationService
{
    public static function send(
        User $recipient,
        string $type,
        string $message,
        ?string $url = null,
        array $data = []
    ): void {
        $payload = array_merge($data, [
            'type'    => $type,
            'message' => $message,
            'url'     => self::sanitizeInternalUrl($url),
        ]);

        try {
            DB::table('notifications')->insert([
                'id'              => (string) Str::uuid(),
                'type'            => $type,
                'notifiable_type' => User::class,
                'notifiable_id'   => $recipient->id,
                'data'            => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'read_at'         => null,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        } catch (Throwable $exception) {
            Log::channel('daily')->warning('[NOTIFICATION_DB_FAILED]', [
                'recipient_id' => $recipient->id,
                'type'         => $type,
                'error'        => $exception->getMessage(),
            ]);
        }

        Log::channel('daily')->info('[NOTIFICATION]', [
            'recipient_id'   => $recipient->id,
            'recipient_name' => $recipient->name,
            'type'           => $type,
            'message'        => $message,
            'url'            => $payload['url'],
            'data'           => $data,
        ]);
    }

    public static function sendToRole(
        string $roleSlug,
        string $type,
        string $message,
        ?string $url = null,
        array $data = []
    ): void {
        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', $roleSlug))
            ->get();

        foreach ($recipients as $recipient) {
            self::send($recipient, $type, $message, $url, $data);
        }

        if ($recipients->isEmpty()) {
            Log::channel('daily')->info('[NOTIFICATION_ROLE_EMPTY]', [
                'role'    => $roleSlug,
                'type'    => $type,
                'message' => $message,
            ]);
        }
    }

    public static function sanitizeInternalUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || ! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return null;
        }

        return $trimmed;
    }
}
