<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $isCancelled ? 'Pemberitahuan Pembatalan Kegiatan' : 'Pemberitahuan Perubahan Kegiatan' }}</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1f2937; background-color: #f9fafb; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 28px; border: 1px solid #e5e7eb;">
        <p style="font-size: 12px; font-weight: bold; color: {{ $isCancelled ? '#b91c1c' : '#b45309' }}; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px;">
            {{ $isCancelled ? 'Pembatalan Kegiatan' : 'Perubahan Informasi Kegiatan' }}
        </p>
        <h2 style="margin-top: 0; color: #111827;">
            Assalamu'alaikum, {{ $participantName }}
        </h2>

        @if ($isCancelled)
            <p>
                Mohon maaf, kami menginformasikan bahwa kegiatan <strong>{{ $activity->name }}</strong> yang Anda ikuti di <strong>PD Pemuda Persis Kabupaten Bandung</strong> telah <strong>dibatalkan</strong> oleh Sekretaris.
            </p>
            <div style="background-color: #fef2f2; border-left: 4px solid #b91c1c; padding: 16px; border-radius: 6px; margin: 20px 0;">
                <p style="margin: 0;"><strong>Alasan Pembatalan:</strong> {{ $cancellationReason ?: 'Tidak dicantumkan.' }}</p>
            </div>
        @else
            <p>
                Kami menginformasikan adanya pembaruan data pada kegiatan <strong>{{ $activity->name }}</strong> yang Anda ikuti (berstatus terdaftar atau daftar tunggu).
            </p>

            @if ($formattedChanges !== [])
                <div style="background-color: #fffbeb; border-left: 4px solid #b45309; padding: 16px; border-radius: 6px; margin: 20px 0;">
                    <p style="margin: 0 0 8px 0;"><strong>Ringkasan Perubahan:</strong></p>
                    <ul style="margin: 0; padding-left: 18px;">
                        @foreach ($formattedChanges as $item)
                            <li style="margin-bottom: 4px;">
                                <strong>{{ $item['label'] }}:</strong> {{ $item['summary'] }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($firstSession)
                <div style="background-color: #f3f4f6; padding: 14px 16px; border-radius: 6px; margin: 16px 0;">
                    <p style="margin: 0 0 6px 0;"><strong>Jadwal Sesi Pertama Saat Ini:</strong> {{ $firstSession->name }} ({{ $firstSession->modeLabel() }})</p>
                    <p style="margin: 0;"><strong>Waktu:</strong> {{ $firstSession->startsAt()->locale('id')->translatedFormat('l, d F Y • H:i') }} WIB</p>
                </div>
            @endif
        @endif

        <p style="margin-top: 24px;">
            <a href="{{ route('kegiatan.show', $activity->id) }}" style="display: inline-block; background-color: {{ $isCancelled ? '#374151' : '#047857' }}; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: bold;">
                Lihat Detail Kegiatan
            </a>
        </p>

        <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 24px 0;">
        <p style="font-size: 12px; color: #6b7280; margin: 0;">
            Pesan ini dikirim secara otomatis oleh Sistem Informasi Pengelolaan PD Pemuda Persis Kabupaten Bandung.
        </p>
    </div>
</body>
</html>