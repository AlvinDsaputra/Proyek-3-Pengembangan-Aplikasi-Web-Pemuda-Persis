<div class="report-content">
    <p class="report-meta">Dibuat: {{ $generatedAt->format('d/m/Y H:i') }} WIB</p>
    <p><strong>Filter:</strong>
        @forelse ($filterLabels as $label => $value)
            {{ $label }}: {{ $value }}{{ $loop->last ? '' : ' · ' }}
        @empty
            Semua data
        @endforelse
    </p>
    <p><strong>Total hasil: {{ $totalRecords }}</strong></p>

    @if ($report === 'rpt-01')
        <p>Terdaftar: {{ $statusCounts->get('registered', 0) }} · Daftar tunggu: {{ $statusCounts->get('waitlisted', 0) }} · Dibatalkan: {{ $statusCounts->get('cancelled', 0) }} (sesuai filter)</p>
        <table>
            <thead><tr><th>No.</th><th>Kegiatan</th><th>Nama lengkap</th><th>NPA</th><th>Asal PC</th><th>Status pendaftaran</th><th>Alasan pembatalan</th></tr></thead>
            <tbody>
                @forelse ($records as $registration)
                    <tr>
                        <td>{{ ($records instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $records->firstItem() : 1) + $loop->index }}</td>
                        <td>{{ $registration->activity->name }}</td><td>{{ $registration->name }}</td><td>{{ $registration->npa }}</td>
                        <td>{{ $registration->branch?->name ?? $registration->asal_pc_code }}</td>
                        <td>{{ $registration->statusLabel() }}</td><td>{{ $registration->cancellation_reason ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Tidak ada pendaftar yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($report === 'rpt-02')
        <p class="report-meta">Rekap per sesi dan PC hanya menghitung peserta terdaftar. Daftar tunggu dan pembatalan tidak dihitung. Belum diputuskan tidak dihitung sebagai Tidak Hadir. Evaluasi berlaku untuk keseluruhan kegiatan.</p>
        @forelse ($records as $session)
            @php($activity = $session->activity)
            @php($summary = $summaries->get($session->id, collect()))
            <section class="report-section">
                <h2>{{ $activity->name }} — {{ $session->name }}</h2>
                <p class="report-meta">{{ $activity->department?->name }} · {{ $session->start_datetime->format('d/m/Y H:i') }} WIB · {{ $session->modeLabel() }}</p>
                <table>
                    <thead><tr><th>Asal PC</th><th>Terdaftar</th><th>Hadir</th><th>Tidak Hadir</th><th>Belum diputuskan</th></tr></thead>
                    <tbody>
                        @forelse ($summary as $row)
                            <tr><td>{{ $row->branch_name ?? $row->asal_pc_code }}</td><td>{{ $row->registered_count }}</td><td>{{ $row->present_count }}</td><td>{{ $row->absent_count }}</td><td>{{ $row->pending_count }}</td></tr>
                        @empty
                            <tr><td colspan="5">Belum ada peserta terdaftar yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr><td>Total sesuai filter PC</td><td>{{ $summary->sum('registered_count') }}</td><td>{{ $summary->sum('present_count') }}</td><td>{{ $summary->sum('absent_count') }}</td><td>{{ $summary->sum('pending_count') }}</td></tr></tfoot>
                </table>
                <h3>Poin penting kegiatan</h3>
                <p class="report-narrative">{{ $activity->evaluation?->highlights ?: 'Belum ada catatan poin penting.' }}</p>
                <h3>Evaluasi penyelenggaraan</h3>
                <p class="report-narrative">{{ $activity->evaluation?->organization_evaluation ?: 'Evaluasi penyelenggaraan belum diisi.' }}</p>
            </section>
        @empty
            <p>Tidak ada sesi kegiatan yang sesuai filter.</p>
        @endforelse
    @else
        <p class="report-meta">Histori memuat presensi setiap sesi untuk peserta terdaftar, termasuk yang belum diputuskan.</p>
        <table>
            <thead><tr><th>No.</th><th>Nama anggota / NPA</th><th>Asal PC</th><th>Kegiatan</th><th>Sesi</th><th>Tanggal sesi (WIB)</th><th>Mode</th><th>Kehadiran</th></tr></thead>
            <tbody>
                @forelse ($records as $row)
                    <tr>
                        <td>{{ ($records instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $records->firstItem() : 1) + $loop->index }}</td>
                        <td>{{ $row->name }}<br>{{ $row->npa }}</td><td>{{ $row->branch_name ?? $row->asal_pc_code }}</td>
                        <td>{{ $row->activity_name }}</td><td>{{ $row->session_name }}</td>
                        <td>{{ \Carbon\Carbon::parse($row->start_datetime)->format('d/m/Y H:i') }}</td>
                        <td>{{ $row->mode === 'online' ? 'Online' : 'Offline' }}</td>
                        <td>{{ \Modules\Kegiatan\Models\ActivitySessionAttendance::labelFor($row->attendance_status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8">Tidak ada riwayat kehadiran yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</div>
