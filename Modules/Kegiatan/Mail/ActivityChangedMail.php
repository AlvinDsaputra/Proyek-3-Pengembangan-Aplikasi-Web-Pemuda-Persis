<?php

namespace Modules\Kegiatan\Mail;

use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\Department;
use Throwable;

class ActivityChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    private const FIELD_LABELS = [
        'department_id' => 'Bidang Penyelenggara',
        'name' => 'Nama Kegiatan',
        'speaker_name' => 'Pemateri / Narasumber',
        'location' => 'Lokasi Utama',
        'contact_person' => 'Narahubung (CP)',
        'start_datetime' => 'Waktu Mulai',
        'end_datetime' => 'Waktu Selesai',
        'quota' => 'Kuota Peserta',
        'description' => 'Deskripsi Kegiatan',
        'sessions' => 'Jadwal & Sesi Kegiatan',
        'cancellation_reason' => 'Alasan Pembatalan',
    ];

    /**
     * @param  array<string, array{from: mixed, to: mixed}>  $changes
     */
    public function __construct(
        public Activity $activity,
        public string $participantName,
        public string $changeType,
        public array $changes = [],
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->changeType === 'cancelled' ? '[Dibatalkan]' : '[Perubahan Kegiatan]';

        return new Envelope(
            subject: "{$prefix} Kegiatan: {$this->activity->name}",
        );
    }

    public function content(): Content
    {
        $firstSession = $this->activity->relationLoaded('sessions')
            ? $this->activity->sessions->first()
            : $this->activity->sessions()->first();

        return new Content(
            view: 'emails.kegiatan.changed',
            with: [
                'isCancelled' => $this->changeType === 'cancelled',
                'firstSession' => $firstSession,
                'formattedChanges' => $this->formatChanges(),
                'cancellationReason' => $this->activity->cancellation_reason
                    ?: ($this->changes['cancellation_reason']['to'] ?? null),
            ],
        );
    }

    /**
     * @return list<array{label: string, summary: string}>
     */
    private function formatChanges(): array
    {
        $items = [];

        foreach ($this->changes as $field => $diff) {
            if (! is_array($diff) || ($field === 'cancellation_reason' && $this->changeType === 'cancelled')) {
                continue;
            }

            $label = self::FIELD_LABELS[$field] ?? Str::headline($field);

            if ($field === 'sessions') {
                $summary = 'Susunan jadwal, mode pelaksanaan, lokasi, atau tautan sesi telah diperbarui.';
            } elseif ($field === 'description') {
                $summary = 'Deskripsi kegiatan telah diperbarui.';
            } else {
                $from = $this->formatScalarValue($field, $diff['from'] ?? null);
                $to = $this->formatScalarValue($field, $diff['to'] ?? null);
                $summary = "{$from} → {$to}";
            }

            $items[] = [
                'label' => $label,
                'summary' => $summary,
            ];
        }

        return $items;
    }

    private function formatScalarValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            return 'Diperbarui';
        }

        if ($field === 'department_id') {
            return Department::query()->whereKey($value)->value('name') ?? (string) $value;
        }

        if (in_array($field, ['start_datetime', 'end_datetime'], true)) {
            try {
                return CarbonImmutable::parse((string) $value, 'Asia/Jakarta')
                    ->locale('id')
                    ->translatedFormat('d M Y • H:i').' WIB';
            } catch (Throwable) {
                return (string) $value;
            }
        }

        return (string) $value;
    }
}