<x-app-layout>
    <x-slot name="header">Log Persetujuan Surat</x-slot>

    @php
        $actionStyles = [
            'submitted'          => 'bg-stone-soft text-ink',
            'resubmitted'        => 'bg-stone-soft text-ink',
            'approved'           => 'bg-brand-soft text-brand-ink',
            'revision_requested' => 'bg-ochre-bg text-ochre',
            'rejected'           => 'bg-red-50 text-red-700',
            'finalized'          => 'bg-pine/10 text-pine',
        ];
    @endphp

    <div class="mx-auto max-w-6xl space-y-6 pb-8">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-ink">Riwayat Log Persetujuan Surat (RPT-03)</h2>
            <p class="mt-1 text-sm text-ink-muted">
                Catatan keputusan pemeriksaan, permintaan revisi, dan pengesahan surat keluar untuk audit internal.
            </p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section aria-label="Filter log persetujuan" class="surface-card p-5">
            <form method="GET" action="{{ route('surat-keluar.approval-logs.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-2">
                    <label for="date_from" class="block text-xs font-semibold text-ink-muted">Dari Tanggal</label>
                    <input
                        id="date_from"
                        name="date_from"
                        type="date"
                        value="{{ request('date_from') }}"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="date_to" class="block text-xs font-semibold text-ink-muted">Sampai Tanggal</label>
                    <input
                        id="date_to"
                        name="date_to"
                        type="date"
                        value="{{ request('date_to') }}"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                </div>

                <div class="lg:col-span-3">
                    <label for="action" class="block text-xs font-semibold text-ink-muted">Status Keputusan</label>
                    <select
                        id="action"
                        name="action"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua keputusan</option>
                        @foreach ($actionLabels as $actionKey => $actionText)
                            <option value="{{ $actionKey }}" @selected(request('action') === $actionKey)>
                                {{ $actionText }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="search" class="block text-xs font-semibold text-ink-muted">Cari Surat atau Pemeriksa</label>
                    <input
                        id="search"
                        name="search"
                        type="text"
                        value="{{ request('search') }}"
                        placeholder="Nomor surat, perihal, atau nama"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                </div>

                <div class="flex items-center gap-2 lg:col-span-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-xl bg-pine px-4 text-sm font-semibold text-white transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2"
                    >
                        Filter
                    </button>

                    @if (request()->hasAny(['date_from', 'date_to', 'action', 'search']))
                        <a
                            href="{{ route('surat-keluar.approval-logs.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-stone-line bg-white px-3 text-xs font-semibold text-ink-muted hover:bg-alabaster hover:text-ink"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        <section aria-label="Tabel log persetujuan surat" class="surface-card overflow-hidden">
            <div class="border-b border-stone-line px-6 py-3.5">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    Total catatan: <span class="tabular-nums text-ink">{{ $logs->total() }}</span>
                </p>
            </div>

            @if ($logs->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-line text-sm">
                        <thead class="bg-alabaster/80 text-left text-xs font-semibold text-ink-muted">
                            <tr>
                                <th class="px-5 py-3">Nomor &amp; Perihal Surat</th>
                                <th class="px-5 py-3">Pemeriksa / Pelaku</th>
                                <th class="px-5 py-3">Tgl Diajukan</th>
                                <th class="px-5 py-3">Tgl Keputusan</th>
                                <th class="px-5 py-3">Keputusan</th>
                                <th class="px-5 py-3">Catatan Revisi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-line bg-white">
                            @foreach ($logs as $log)
                                <tr class="transition-colors duration-150 hover:bg-alabaster/60">
                                    <td class="px-5 py-4 align-top">
                                        <p class="font-semibold tabular-nums text-ink">
                                            {{ $log->outgoingLetter?->letter_number ?: 'Belum bernomor' }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink-muted">
                                            {{ $log->outgoingLetter?->subject ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 align-top">
                                        <p class="font-medium text-ink">{{ $log->user?->name ?? '-' }}</p>
                                        @if ($log->user?->npa)
                                            <p class="mt-0.5 text-xs tabular-nums text-ink-muted">NPA: {{ $log->user->npa }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 align-top whitespace-nowrap tabular-nums text-ink-muted">
                                        {{ $log->outgoingLetter?->submitted_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 align-top whitespace-nowrap tabular-nums text-ink-muted">
                                        {{ $log->created_at?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 align-top whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $actionStyles[$log->action] ?? 'bg-stone-soft text-ink-muted' }}">
                                            {{ $log->action_label }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 align-top text-xs leading-relaxed text-ink-muted">
                                        {{ $log->notes ?: '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="border-t border-stone-line px-6 py-4">
                        {{ $logs->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-semibold text-ink">Belum ada riwayat log persetujuan surat.</p>
                    <p class="mt-1 text-xs text-ink-muted">
                        Catatan akan muncul otomatis setelah draf surat diajukan dan diperiksa oleh Ketua PD.
                    </p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
