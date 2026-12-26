<div class="report-content">
    <p class="report-meta">Dibuat: {{ $generatedAt->format('d/m/Y H:i') }} WIB</p>
    <p><strong>Filter:</strong>
        @forelse ($filterLabels as $label => $value)
            {{ $label }}: {{ $value }}{{ $loop->last ? '' : ' · ' }}
        @empty
            Semua data
        @endforelse
    </p>
    @if ($report === 'rpt-01')
        <p><strong>{{ $totalRecords }} pendaftar dalam {{ $totalActivities }} kegiatan</strong></p>
        <p>Terdaftar: {{ $statusCounts->get('registered', 0) }} · Daftar tunggu: {{ $statusCounts->get('waitlisted', 0) }} · Dibatalkan: {{ $statusCounts->get('cancelled', 0) }} (sesuai filter)</p>
        <p class="report-meta">Total pendaftar mencakup seluruh status: terdaftar, daftar tunggu, dan dibatalkan.</p>

        @if ($export)
            @forelse ($activitySummaries as $activity)
                <section class="report-section">
                    <h2>{{ $loop->iteration }}. {{ $activity->name }}</h2>
                    <p class="report-meta">
                        {{ $activity->department?->name }}
                        · {{ $activity->start_datetime?->format('d/m/Y H:i') }} WIB
                        @if ($activity->location) · {{ $activity->location }} @endif
                        · Kuota: {{ $activity->quota }}
                    </p>
                    <p>Terdaftar: {{ $activity->registered_count }} · Daftar tunggu: {{ $activity->waitlisted_count }} · Dibatalkan: {{ $activity->cancelled_count }} · Total pendaftar: {{ $activity->total_registrations_count }}</p>
                    <table>
                        <thead><tr><th>No.</th><th>Nama lengkap</th><th>NPA</th><th>Asal PC</th><th>Status pendaftaran</th><th>Alasan pembatalan</th></tr></thead>
                        <tbody>
                            @forelse ($activity->registrations as $registration)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $registration->name }}</td><td>{{ $registration->npa }}</td>
                                    <td>{{ $registration->branch?->name ?? $registration->asal_pc_code }}</td>
                                    <td>{{ $registration->statusLabel() }}</td><td>{{ $registration->cancellation_reason ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">Tidak ada pendaftar yang sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </section>
            @empty
                <p>Tidak ada pendaftar yang sesuai filter.</p>
            @endforelse
        @elseif ($selectedActivity)
            @php
                $backFilters = ['report' => 'rpt-01'] + array_diff_key($filters, ['activity_id' => true]);
            @endphp
            <p class="report-actions"><a href="{{ route('kegiatan.reports.show', $backFilters) }}">&larr; Kembali ke rekap per kegiatan</a></p>
            <section class="report-section">
                <h2>{{ $selectedActivity->name }}</h2>
                <p class="report-meta">
                    {{ $selectedActivity->department?->name }}
                    · {{ $selectedActivity->start_datetime?->format('d/m/Y H:i') }} WIB
                    @if ($selectedActivity->location) · {{ $selectedActivity->location }} @endif
                    · Kuota: {{ $selectedActivity->quota }}
                </p>
                <table>
                    <thead><tr><th>No.</th><th>Nama lengkap</th><th>NPA</th><th>Asal PC</th><th>Status pendaftaran</th><th>Alasan pembatalan</th></tr></thead>
                    <tbody>
                        @forelse ($records as $registration)
                            <tr>
                                <td>{{ $records->firstItem() + $loop->index }}</td>
                                <td>{{ $registration->name }}</td><td>{{ $registration->npa }}</td>
                                <td>{{ $registration->branch?->name ?? $registration->asal_pc_code }}</td>
                                <td>{{ $registration->statusLabel() }}</td><td>{{ $registration->cancellation_reason ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Tidak ada pendaftar yang sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @else
            <table>
                <thead><tr><th>No.</th><th>Kegiatan</th><th>Tanggal kegiatan</th><th>Terdaftar</th><th>Daftar tunggu</th><th>Dibatalkan</th><th>Total pendaftar</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($activitySummaries as $activity)
                        <tr>
                            <td>{{ $activitySummaries->firstItem() + $loop->index }}</td>
                            <td>{{ $activity->name }}<br><span class="report-meta">{{ $activity->department?->name }}</span></td>
                            <td>{{ $activity->start_datetime?->format('d/m/Y H:i') }} WIB</td>
                            <td>{{ $activity->registered_count }}</td>
                            <td>{{ $activity->waitlisted_count }}</td>
                            <td>{{ $activity->cancelled_count }}</td>
                            <td>{{ $activity->total_registrations_count }}</td>
                            <td><a href="{{ route('kegiatan.reports.show', ['report' => 'rpt-01', 'activity_id' => $activity->id] + $filters) }}">Lihat daftar peserta</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8">Tidak ada pendaftar yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
                @if ($activitySummaries->count() > 0)
                    <tfoot>
                        <tr>
                            <td colspan="3">Total sesuai filter</td>
                            <td>{{ $statusCounts->get('registered', 0) }}</td>
                            <td>{{ $statusCounts->get('waitlisted', 0) }}</td>
                            <td>{{ $statusCounts->get('cancelled', 0) }}</td>
                            <td>{{ $totalRecords }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        @endif
    @elseif ($report === 'rpt-02')
        <p><strong>Total hasil: {{ $totalRecords }}</strong></p>
    @elseif ($report === 'rpt-03')
        @if ($isMemberDetail)
            <p><strong>Total riwayat: {{ number_format($totalRecords) }}</strong>@if ($memberSummary) · {{ number_format((int) $memberSummary->activity_count) }} kegiatan · {{ number_format((int) $memberSummary->session_count) }} sesi @endif</p>
            @if ($memberSummary)
                <p class="report-meta">Hadir: {{ number_format((int) $memberSummary->present_count) }} · Tidak Hadir: {{ number_format((int) $memberSummary->absent_count) }} · Belum diputuskan: {{ number_format((int) $memberSummary->pending_count) }}</p>
            @endif
        @else
            <p><strong>{{ number_format((int) $rpt03Totals->member_count) }} anggota</strong> · {{ number_format((int) $rpt03Totals->activity_count) }} kegiatan · {{ number_format((int) $rpt03Totals->session_count) }} sesi</p>
            <p class="report-meta">Hadir: {{ number_format((int) $rpt03Totals->present_count) }} · Tidak Hadir: {{ number_format((int) $rpt03Totals->absent_count) }} · Belum diputuskan: {{ number_format((int) $rpt03Totals->pending_count) }}</p>
        @endif
    @else
        <p><strong>Total hasil: {{ $totalRecords }}</strong></p>
    @endif

    @if ($report === 'rpt-02')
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
    @elseif ($report === 'rpt-03')
        <p class="report-meta">Histori memuat presensi setiap sesi untuk peserta terdaftar, termasuk yang belum diputuskan.</p>
        @if ($isMemberDetail)
            <table>
                <thead><tr><th>No.</th><th>Nama anggota / NPA</th><th>Asal PC</th><th>Kegiatan</th><th>Sesi</th><th>Tanggal sesi (WIB)</th><th>Mode</th><th>Kehadiran</th></tr></thead>
                <tbody>
                    @forelse ($records as $row)
                        <tr>
                            <td>{{ ($export ? $loop->iteration : $records->firstItem() + $loop->index) }}</td>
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
        @else
            <table>
                <thead>
                    <tr>
                        <th>No.</th><th>Nama anggota / NPA</th><th>Asal PC</th><th>Kegiatan</th><th>Sesi</th>
                        <th>Hadir</th><th>Tidak Hadir</th><th>Belum diputuskan</th>
                        @if (! $export)
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $member)
                        <tr>
                            <td>{{ ($export ? $loop->iteration : $records->firstItem() + $loop->index) }}</td>
                            <td>{{ $member->name }}<br>{{ $member->npa }}</td><td>{{ $member->branch_name ?? $member->asal_pc_code }}</td>
                            <td>{{ number_format((int) $member->activity_count) }}</td>
                            <td>{{ number_format((int) $member->session_count) }}</td>
                            <td>{{ number_format((int) $member->present_count) }}</td>
                            <td>{{ number_format((int) $member->absent_count) }}</td>
                            <td>{{ number_format((int) $member->pending_count) }}</td>
                            @if (! $export)
                                <td>
                                    <a href="{{ route('kegiatan.reports.show', ['report' => 'rpt-03', 'member_id' => $member->user_id] + array_diff_key($filters, ['member_id' => true])) }}">Lihat riwayat</a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $export ? 8 : 9 }}">Tidak ada anggota dengan riwayat kehadiran yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    @endif
</div>
