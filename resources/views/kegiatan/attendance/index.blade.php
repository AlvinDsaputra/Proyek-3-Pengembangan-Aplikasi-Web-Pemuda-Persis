<x-kegiatan-shell title="Presensi Kegiatan">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="surface-card p-6">
            <h1 class="text-2xl font-bold text-ink">Presensi per sesi</h1>
            <p class="mt-2 text-ink-muted">Cocokkan peserta dengan lembar kehadiran fisik atau laporan platform meeting, lalu catat hasilnya.</p>
        </header>
        <section class="surface-card overflow-x-auto p-6">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b"><th class="p-3">Kegiatan / sesi</th><th class="p-3">Jadwal (WIB)</th><th class="p-3">Mode</th><th class="p-3">Tindakan</th></tr></thead>
                <tbody>
                @forelse ($sessions as $session)
                    <tr class="border-b">
                        <td class="p-3">{{ $session->activity->name }}<br><strong>{{ $session->name }}</strong></td>
                        <td class="p-3">{{ $session->start_datetime->format('d/m/Y H:i') }}</td>
                        <td class="p-3">{{ $session->modeLabel() }}</td>
                        <td class="p-3"><a class="font-semibold text-brand underline" href="{{ route('kegiatan.attendance.edit', $session) }}">Catat presensi</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6">Belum ada sesi kegiatan yang dapat dicatat.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
        {{ $sessions->links() }}
    </div>
</x-kegiatan-shell>

