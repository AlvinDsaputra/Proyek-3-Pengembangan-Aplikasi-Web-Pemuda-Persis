<x-app-layout>
    <x-slot name="header">Rekap Surat Keluar</x-slot>

    @php
        $statusStyles = [
            'draft'            => 'bg-stone-soft text-ink-muted',
            'pending_approval' => 'bg-ochre-bg text-ochre',
            'revision_needed'  => 'bg-red-50 text-red-700',
            'approved'         => 'bg-brand-soft text-brand-ink',
            'final'            => 'bg-pine/10 text-pine',
        ];
        $exportQuery = request()->only(['period_id', 'month', 'year', 'letter_type_id', 'status', 'search']);
        $exportPdfUrl = route('surat-keluar.rekap.pdf', $exportQuery);
        $exportExcelUrl = route('surat-keluar.rekap.excel', $exportQuery);
        $exportCsvUrl = route('surat-keluar.rekap.csv', $exportQuery);
    @endphp

    <div class="mx-auto max-w-6xl space-y-6 pb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-ink">Rekapitulasi Surat Keluar</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Ringkasan jumlah surat per jenis (RPT-02) serta tabel rekapitulasi yang dapat difilter dan diekspor ke PDF, Excel, atau CSV (RPT-01).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="{{ $exportExcelUrl }}"
                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-pine/30 bg-white px-4 py-2.5 text-sm font-semibold text-pine transition-[transform,border-color,background-color] duration-150 ease-spring hover:-translate-y-0.5 hover:border-brand hover:bg-brand-soft/60 hover:text-brand-ink active:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    <span>Ekspor Excel</span>
                </a>

                <a
                    href="{{ $exportCsvUrl }}"
                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-stone-line bg-white px-4 py-2.5 text-sm font-semibold text-ink transition-[transform,border-color,background-color] duration-150 ease-spring hover:-translate-y-0.5 hover:border-brand/40 hover:bg-alabaster hover:text-brand-ink active:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Ekspor CSV</span>
                </a>

                <a
                    href="{{ $exportPdfUrl }}"
                    class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-[transform,background-color] duration-150 ease-spring hover:-translate-y-0.5 hover:bg-brand-hover active:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Ekspor PDF</span>
                </a>
            </div>
        </div>

        <section aria-label="Ringkasan surat per jenis" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    Ringkasan per Jenis Surat
                </h3>
                <span class="text-xs text-ink-muted">
                    {{ $summaryPeriod ? 'Periode: ' . $summaryPeriod->name : 'Semua periode' }}
                </span>
            </div>

            @if ($summaryByType->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($summaryByType as $item)
                        @php
                            $isSelectedType = (string) request('letter_type_id') === (string) $item['id'];
                            $cardParams = request()->only(['period_id', 'month', 'year', 'status', 'search']);
                            if (! $isSelectedType) {
                                $cardParams['letter_type_id'] = $item['id'];
                            }
                        @endphp
                        <a
                            href="{{ route('surat-keluar.rekap.index', $cardParams) }}"
                            @if ($isSelectedType) aria-current="true" @endif
                            class="surface-card flex min-h-[88px] flex-col justify-between p-4 transition-colors duration-150 hover:border-brand/40 hover:bg-alabaster/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ $isSelectedType ? 'border-brand ring-1 ring-brand/30' : '' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-brand-soft px-2 py-0.5 text-xs font-semibold tabular-nums text-brand-ink">
                                    {{ $item['code'] }}
                                </span>
                                <span class="text-xl font-bold tabular-nums text-ink">
                                    {{ $item['total'] }}
                                </span>
                            </div>
                            <p class="mt-2 line-clamp-2 text-xs font-medium leading-snug text-ink-muted">
                                {{ $item['name'] }}
                            </p>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="surface-card p-5 text-sm text-ink-muted">
                    Belum ada master jenis surat yang terdaftar.
                </div>
            @endif
        </section>

        <section aria-label="Filter rekap surat keluar" class="surface-card p-5">
            <form method="GET" action="{{ route('surat-keluar.rekap.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-3">
                    <label for="period_id" class="block text-xs font-semibold text-ink-muted">Periode Kepengurusan</label>
                    <select
                        id="period_id"
                        name="period_id"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua periode</option>
                        @foreach ($periods as $period)
                            <option value="{{ $period->id }}" @selected((string) request('period_id') === (string) $period->id)>
                                {{ $period->name }}{{ $period->is_active ? ' (Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="month" class="block text-xs font-semibold text-ink-muted">Bulan</label>
                    <select
                        id="month"
                        name="month"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua bulan</option>
                        @foreach ($monthLabels as $monthNum => $monthName)
                            <option value="{{ $monthNum }}" @selected((string) request('month') === (string) $monthNum)>
                                {{ $monthName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="year" class="block text-xs font-semibold text-ink-muted">Tahun</label>
                    <select
                        id="year"
                        name="year"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua tahun</option>
                        @foreach ($availableYears as $yearOption)
                            <option value="{{ $yearOption }}" @selected((string) request('year') === (string) $yearOption)>
                                {{ $yearOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="letter_type_id" class="block text-xs font-semibold text-ink-muted">Jenis Surat</label>
                    <select
                        id="letter_type_id"
                        name="letter_type_id"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua jenis</option>
                        @foreach ($letterTypes as $type)
                            <option value="{{ $type->id }}" @selected((string) request('letter_type_id') === (string) $type->id)>
                                {{ $type->code }} - {{ $type->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="status" class="block text-xs font-semibold text-ink-muted">Status</label>
                    <select
                        id="status"
                        name="status"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua status</option>
                        @foreach ($statusLabels as $statusKey => $statusText)
                            <option value="{{ $statusKey }}" @selected(request('status') === $statusKey)>
                                {{ $statusText }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-9">
                    <label for="search" class="block text-xs font-semibold text-ink-muted">Cari Nomor Surat, Perihal, atau Pihak Tujuan</label>
                    <input
                        id="search"
                        name="search"
                        type="text"
                        value="{{ request('search') }}"
                        placeholder="Ketik nomor surat, perihal, atau penerima"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                </div>

                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-3">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-xl bg-pine px-4 text-sm font-semibold text-white transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2"
                    >
                        Terapkan Filter
                    </button>

                    @if (request()->hasAny(['period_id', 'month', 'year', 'letter_type_id', 'status', 'search']))
                        <a
                            href="{{ route('surat-keluar.rekap.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-stone-line bg-white px-3.5 text-xs font-semibold text-ink-muted hover:bg-alabaster hover:text-ink"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        <section aria-label="Tabel rekap surat keluar" class="surface-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-line px-6 py-3.5">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    Total surat sesuai filter: <span class="tabular-nums text-ink">{{ $totalLetters }}</span>
                </p>

                @if (! empty($filterLabels))
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($filterLabels as $label => $value)
                            <span class="rounded-full border border-stone-line bg-alabaster px-2.5 py-0.5 text-xs text-ink-muted">
                                <strong class="font-semibold text-ink">{{ $label }}:</strong> {{ $value }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($letters->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-line text-sm">
                        <thead class="bg-alabaster/80 text-left text-xs font-semibold text-ink-muted">
                            <tr>
                                <th class="px-5 py-3">Nomor Surat</th>
                                <th class="px-5 py-3">Jenis &amp; Kode Tujuan</th>
                                <th class="px-5 py-3">Perihal &amp; Pihak Tujuan</th>
                                <th class="px-5 py-3">Tgl Surat</th>
                                <th class="px-5 py-3">Tgl Disetujui</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-line bg-white">
                            @foreach ($letters as $letter)
                                <tr class="transition-colors duration-150 hover:bg-alabaster/60">
                                    <td class="px-5 py-4 align-top">
                                        <p class="font-semibold tabular-nums text-ink whitespace-nowrap">
                                            {{ $letter->letter_number ?: 'Belum bernomor' }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink-muted">
                                            {{ $letter->organizationalPeriod?->name ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 align-top">
                                        <p class="font-medium text-ink">
                                            {{ $letter->letterType?->code ?? '-' }}
                                            @if ($letter->letterType?->name)
                                                <span class="font-normal text-ink-muted">({{ $letter->letterType->name }})</span>
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink-muted">
                                            Kode tujuan: {{ $letter->letterDestinationCode?->code ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 align-top">
                                        <p class="font-semibold text-ink">{{ $letter->subject }}</p>
                                        <p class="mt-0.5 text-xs text-ink-muted">Kepada: {{ $letter->recipient_name }}</p>
                                    </td>
                                    <td class="px-5 py-4 align-top whitespace-nowrap tabular-nums text-ink-muted">
                                        {{ $letter->letter_date?->format('d/m/Y') ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 align-top whitespace-nowrap tabular-nums text-ink-muted">
                                        {{ $letter->approved_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 align-top whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusStyles[$letter->status] ?? 'bg-stone-soft text-ink-muted' }}">
                                            {{ $statusLabels[$letter->status] ?? $letter->status_label }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 align-top whitespace-nowrap text-right space-x-3">
                                        <a href="{{ route('surat-keluar.draf.show', $letter) }}"
                                           class="text-xs font-semibold text-pine hover:underline">Detail</a>
                                        @can('downloadPdf', $letter)
                                            @if ($letter->isApprovedOrFinal())
                                                @if ($letter->letter_template_id)
                                                    <a href="{{ route('surat-keluar.draf.docx', $letter) }}"
                                                       class="text-xs font-semibold text-ink hover:underline">DOCX</a>
                                                @endif
                                                <a href="{{ route('surat-keluar.draf.pdf', $letter) }}"
                                                   class="text-xs font-semibold text-pine-deep hover:underline">PDF</a>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($letters->hasPages())
                    <div class="border-t border-stone-line px-6 py-4">
                        {{ $letters->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-semibold text-ink">Belum ada data surat keluar yang cocok dengan filter ini.</p>
                    <p class="mt-1 text-xs text-ink-muted">
                        Coba longgarkan filter periode, jenis surat, atau status untuk melihat data lainnya.
                    </p>
                    @if (request()->hasAny(['period_id', 'month', 'year', 'letter_type_id', 'status', 'search']))
                        <div class="mt-4">
                            <a
                                href="{{ route('surat-keluar.rekap.index') }}"
                                class="inline-flex min-h-[44px] items-center rounded-xl border border-stone-line bg-white px-4 text-xs font-semibold text-ink hover:bg-alabaster"
                            >
                                Reset Semua Filter
                            </a>
                        </div>
                    @endif
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
