<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengingat Jadwal Kegiatan (H-7)</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1f2937; background-color: #f9fafb; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 28px; border: 1px solid #e5e7eb;">
        <p style="font-size: 12px; font-weight: bold; color: #047857; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 6px;">
            Pengingat Jadwal Kegiatan (H-7)
        </p>
        <h2 style="margin-top: 0; color: #111827;">
            Assalamu'alaikum, {{ $participantName }}
        </h2>

        <p>
            Kami mengingatkan bahwa sesi pertama kegiatan yang Anda daftari di <strong>PD Pemuda Persis Kabupaten Bandung</strong> akan dilaksanakan <strong>7 hari lagi</strong>:
        </p>

        <div style="background-color: #f3f4f6; border-left: 4px solid #047857; padding: 16px; border-radius: 6px; margin: 20px 0;">
            <p style="margin: 0 0 8px 0;"><strong>Nama Kegiatan:</strong> {{ $activity->name }}</p>
            @if ($firstSession)
                <p style="margin: 0 0 8px 0;"><strong>Sesi Pertama:</strong> {{ $firstSession->name }} ({{ $firstSession->modeLabel() }})</p>
                <p style="margin: 0 0 8px 0;"><strong>Waktu:</strong> {{ $firstSession->startsAt()->locale('id')->translatedFormat('l, d F Y • H:i') }} WIB</p>
                <p style="margin: 0 0 8px 0;">
                    <strong>{{ $firstSession->mode === 'online' ? 'Tautan Meeting' : 'Lokasi' }}:</strong>
                    @if ($firstSession->mode === 'online')
                        {{ $firstSession->meeting_url ?: 'Lihat detail kegiatan' }}
                    @else
                        {{ $firstSession->location ?: $activity->location }}
                    @endif
                </p>
            @else
                <p style="margin: 0 0 8px 0;"><strong>Waktu:</strong> {{ $activity->start_datetime->locale('id')->translatedFormat('l, d F Y • H:i') }} WIB</p>
                <p style="margin: 0 0 8px 0;"><strong>Lokasi:</strong> {{ $activity->location }}</p>
            @endif
            @if ($activity->speaker_name)
                <p style="margin: 0;"><strong>Pemateri:</strong> {{ $activity->speaker_name }}</p>
            @endif
        </div>

        <p>
            Mohon hadir tepat waktu sesuai jadwal sesi yang tercantum di atas.
        </p>

        <p style="margin-top: 24px;">
            <a href="{{ route('kegiatan.show', $activity->id) }}" style="display: inline-block; background-color: #047857; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: bold;">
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