<div class="report-content">
    <p class="report-meta">Dibuat: {{ $generatedAt->format('d/m/Y H:i') }} WIB</p>
    <p><strong>Filter:</strong>
        @forelse ($filterLabels as $label => $value)
            {{ $label }}: {{ $value }}{{ $loop->last ? '' : ' · ' }}
        @empty
            Semua data
        @endforelse
    </p>
    <p><strong>Total hasil: {{ $totalRecords }}</strong>
        @if ($report === 'rpt-01') · Pendaftar aktif sesuai filter: <strong>{{ $activeCount }}</strong>@endif
    </p>

    @if ($report === 'rpt-01')
        <p class="report-meta">Pengajuan pembatalan tetap dihitung aktif sampai dikonfirmasi Bidang Administrasi.</p>
        <table>
            <thead><tr><th>No.</th><th>Kegiatan</th><th>Nama lengkap</th><th>NPA</th><th>Asal PC</th><th>Status pendaftaran</th><th>Alasan pembatalan</th></tr></thead>
            <tbody>
                @forelse ($records as $registration)
                    <tr>
                        <td>{{ ($records instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $records->firstItem() : 1) + $loop->index }}</td>
                        <td>{{ $registration->activity->name }}</td>
                        <td>{{ $registration->name }}</td><td>{{ $registration->npa }}</td>
                        <td>{{ $registration->branch?->name ?? $registration->asal_pc_code }}</td>
                        <td>{{ $registration->statusLabel() }}</td><td>{{ $registration->cancellation_reason ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Tidak ada pendaftar yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($report === 'rpt-02')
        <p class="report-meta">Pendaftar online dihitung dari pendaftaran aktif. Hadir aktual mencakup peserta online dan peserta di lokasi; status belum diselaraskan tidak dihitung sebagai Tidak Hadir. Evaluasi berlaku untuk keseluruhan kegiatan.</p>
        @forelse ($records as $activity)
            @php($summary = $summaries->get($activity->id, collect()))
            <section class="report-section">
                <h2>{{ $activity->name }}</h2>
                <p class="report-meta">{{ $activity->department?->name }} · {{ $activity->start_datetime->format('d/m/Y H:i') }} WIB · {{ $activity->statusLabel() }}</p>
                <table>
                    <thead><tr><th>Asal PC</th><th>Pendaftar online aktif</th><th>Hadir aktual</th><th>Tidak Hadir</th><th>Belum diselaraskan</th></tr></thead>
                    <tbody>
                        @forelse ($summary as $row)
                            <tr><td>{{ $row->branch?->name ?? $row->asal_pc_code }}</td><td>{{ $row->online_count }}</td><td>{{ $row->present_count }}</td><td>{{ $row->absent_count }}</td><td>{{ $row->pending_count }}</td></tr>
                        @empty
                            <tr><td colspan="5">Belum ada peserta aktif yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot><tr><td>Total sesuai filter PC</td><td>{{ $summary->sum('online_count') }}</td><td>{{ $summary->sum('present_count') }}</td><td>{{ $summary->sum('absent_count') }}</td><td>{{ $summary->sum('pending_count') }}</td></tr></tfoot>
                </table>
                <h3>Poin penting kegiatan</h3>
                <p class="report-narrative">{{ $activity->evaluation?->highlights ?: 'Belum ada catatan poin penting.' }}</p>
                <h3>Evaluasi penyelenggaraan</h3>
                <p class="report-narrative">{{ $activity->evaluation?->organization_evaluation ?: 'Evaluasi penyelenggaraan belum diisi.' }}</p>
                <h3>Evaluasi kepesertaan</h3>
                <p class="report-narrative">{{ $activity->evaluation?->participant_evaluation ?: 'Evaluasi kepesertaan belum diisi.' }}</p>
            </section>
        @empty
            <p>Tidak ada kegiatan yang sesuai filter.</p>
        @endforelse
    @else
        <p class="report-meta">Histori hanya memuat keikutsertaan dengan status akhir Hadir.</p>
        <table>
            <thead><tr><th>No.</th><th>Nama anggota / NPA</th><th>Asal PC</th><th>Kegiatan</th><th>Tanggal pelaksanaan</th><th>Bidang penyelenggara</th><th>Kehadiran akhir</th></tr></thead>
            <tbody>
                @forelse ($records as $registration)
                    <tr>
                        <td>{{ ($records instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $records->firstItem() : 1) + $loop->index }}</td>
                        <td>{{ $registration->name }}<br>{{ $registration->npa }}</td>
                        <td>{{ $registration->branch?->name ?? $registration->asal_pc_code }}</td>
                        <td>{{ $registration->activity->name }}</td>
                        <td>{{ $registration->activity->start_datetime->format('d/m/Y') }}</td>
                        <td>{{ $registration->activity->department?->name }}</td>
                        <td>{{ $registration->attendanceLabel() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Tidak ada riwayat kehadiran yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</div>
