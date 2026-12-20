<x-kegiatan-shell :title="$title">
    @php
        $dateScopeLabel = $report === 'rpt-01' ? 'Tanggal kegiatan' : 'Tanggal sesi';
        $dateFromValue = old('date_from', $filters['date_from'] ?? '');
        $dateToValue = old('date_to', $filters['date_to'] ?? '');
    @endphp
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="surface-card p-6">
            <p class="text-sm font-semibold text-brand">Laporan Kegiatan</p>
            <h1 class="mt-2 text-2xl font-bold text-ink">{{ $title }}</h1>
            <p class="mt-2 text-sm text-ink-muted">Pilih parameter untuk meninjau data dan mengunduh laporan PDF.</p>
            <nav aria-label="Jenis laporan" class="mt-5 flex flex-wrap gap-2">
                @foreach ($reportTitles as $code => $label)
                    @can('kegiatan-report', $code)
                        <a href="{{ route('kegiatan.reports.show', $code) }}" @if ($report === $code) aria-current="page" @endif
                            class="rounded-xl border border-stone-line px-4 py-2 text-sm font-semibold {{ $report === $code ? 'bg-pine text-white' : 'bg-white text-ink hover:bg-stone-soft' }}">
                            {{ $label }}
                        </a>
                    @endcan
                @endforeach
            </nav>
        </header>

        <section class="surface-card p-6" aria-label="Filter laporan">
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-xl bg-red-50 p-4 text-sm text-red-800">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form method="GET" action="{{ route('kegiatan.reports.show', $report) }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @if ($report !== 'rpt-03')
                    <div>
                        <label for="activity_id" class="block text-sm font-semibold text-ink">Nama kegiatan</label>
                        <select id="activity_id" name="activity_id" class="mt-1 w-full rounded-xl border-stone-line">
                            <option value="">Semua kegiatan</option>
                            @foreach ($activities as $activity)
                                <option value="{{ $activity->id }}" @selected((string) ($filters['activity_id'] ?? '') === (string) $activity->id)>{{ $activity->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label for="member" class="block text-sm font-semibold text-ink">Nama anggota atau NPA</label>
                        <input id="member" name="member" value="{{ $filters['member'] ?? '' }}" maxlength="255" placeholder="Cari nama atau NPA" class="mt-1 w-full rounded-xl border-stone-line">
                    </div>
                @endif
                <div>
                    <label for="branch_code" class="block text-sm font-semibold text-ink">Asal PC</label>
                    <select id="branch_code" name="branch_code" class="mt-1 w-full rounded-xl border-stone-line">
                        <option value="">Semua Pimpinan Cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->code }}" @selected(($filters['branch_code'] ?? '') === $branch->code)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($report === 'rpt-01')
                    <div>
                        <label for="status" class="block text-sm font-semibold text-ink">Status pendaftaran</label>
                        <select id="status" name="status" class="mt-1 w-full rounded-xl border-stone-line">
                            <option value="">Semua status</option>
                            <option value="registered" @selected(($filters['status'] ?? '') === 'registered')>Terdaftar</option>
                            <option value="waitlisted" @selected(($filters['status'] ?? '') === 'waitlisted')>Daftar tunggu</option>
                            <option value="cancelled" @selected(($filters['status'] ?? '') === 'cancelled')>Dibatalkan</option>
                        </select>
                    </div>
                @elseif ($report === 'rpt-02')
                    <div>
                        <label for="department_id" class="block text-sm font-semibold text-ink">Bidang penyelenggara</label>
                        <select id="department_id" name="department_id" class="mt-1 w-full rounded-xl border-stone-line">
                            <option value="">Semua bidang</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((string) ($filters['department_id'] ?? '') === (string) $department->id)>{{ $department->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="date_from_day" class="block text-sm font-semibold text-ink">{{ $dateScopeLabel }} mulai</label>
                    <div class="mt-1">
                        <x-date-input name="date_from" :value="$dateFromValue" />
                    </div>
                    <p class="mt-1 text-xs text-ink-muted">Format dd/mm/yyyy atau pilih dari kalender.</p>
                </div>
                <div>
                    <label for="date_to_day" class="block text-sm font-semibold text-ink">{{ $dateScopeLabel }} sampai</label>
                    <div class="mt-1">
                        <x-date-input name="date_to" :value="$dateToValue" />
                    </div>
                    <p class="mt-1 text-xs text-ink-muted">Format dd/mm/yyyy atau pilih dari kalender.</p>
                </div>
                <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-3">
                    <button class="rounded-xl bg-pine px-5 py-3 text-sm font-semibold text-white hover:bg-pine-deep">Terapkan filter</button>
                    <a href="{{ route('kegiatan.reports.show', $report) }}" class="rounded-xl border border-stone-line px-5 py-3 text-sm font-semibold text-ink">Reset</a>
                    <a href="{{ route('kegiatan.reports.pdf', ['report' => $report] + $filters) }}" class="rounded-xl bg-brand px-5 py-3 text-sm font-semibold text-white hover:bg-brand-hover">Unduh PDF</a>
                </div>
            </form>
            <p class="mt-3 text-sm text-ink-muted">PDF memuat seluruh hasil sesuai filter yang sudah diterapkan, termasuk data pada halaman berikutnya.</p>
        </section>

        <section class="surface-card overflow-x-auto p-6" aria-label="Hasil laporan">
            @include('kegiatan.reports.styles')
            @include('kegiatan.reports.content')
        </section>
        @if ($records instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            {{ $records->links() }}
        @elseif (($activitySummaries ?? null) instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            {{ $activitySummaries->links() }}
        @endif
    </div>
</x-kegiatan-shell>
