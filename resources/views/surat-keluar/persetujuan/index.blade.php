<x-app-layout>
    <x-slot name="header">Persetujuan Surat Keluar</x-slot>

    @php
        $tabs = [
            ['key' => 'pending_approval', 'label' => 'Menunggu Persetujuan', 'count' => $pendingCount],
            ['key' => 'revision_needed', 'label' => 'Perlu Revisi', 'count' => $revisionCount],
            ['key' => 'approved', 'label' => 'Disetujui', 'count' => $approvedCount],
            ['key' => 'all', 'label' => 'Semua', 'count' => $pendingCount + $revisionCount + $approvedCount],
        ];

        $statusBadges = [
            'pending_approval' => 'bg-ochre-bg text-ochre border border-ochre-border/60',
            'revision_needed' => 'bg-danger-bg text-danger border border-danger/20',
            'approved' => 'bg-brand-soft text-brand-ink border border-brand/20',
            'final' => 'bg-brand-soft text-brand-ink border border-brand/20',
        ];
    @endphp

    <div class="mx-auto max-w-6xl space-y-6 pb-8">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-brand/25 bg-brand-soft px-4 py-3 text-sm font-medium text-brand-ink">
                {{ session('success') }}
            </div>
        @endif

        <section class="surface-card overflow-hidden">
            <div class="flex flex-col gap-4 border-b border-stone-line px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-ink">Antrean Persetujuan Ketua PD</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        Tinjau surat keluar yang diajukan Sekretaris, setujui untuk pengesahan, atau kirim catatan revisi.
                    </p>
                </div>

                <form method="GET" action="{{ route('surat-keluar.persetujuan.index') }}" class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                    <label for="search-persetujuan" class="sr-only">Cari surat</label>
                    <input
                        id="search-persetujuan"
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari nomor, perihal, penerima..."
                        class="min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25 sm:w-64"
                    >
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl bg-brand px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-brand-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                    >
                        Cari
                    </button>
                    @if (request()->filled('search'))
                        <a
                            href="{{ route('surat-keluar.persetujuan.index', ['status' => $activeStatus]) }}"
                            class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl border border-stone-line bg-white px-3.5 text-sm font-medium text-ink transition-colors duration-150 hover:bg-stone-soft"
                        >
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="flex flex-wrap items-center gap-2 border-b border-stone-line bg-alabaster/70 px-5 py-3" role="navigation" aria-label="Filter status persetujuan">
                @foreach ($tabs as $tab)
                    @php
                        $isActive = $activeStatus === $tab['key'];
                    @endphp
                    <a
                        href="{{ route('surat-keluar.persetujuan.index', array_filter(['status' => $tab['key'], 'search' => request('search')])) }}"
                        @if ($isActive) aria-current="page" @endif
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-xl px-3.5 text-xs font-semibold transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ $isActive ? 'bg-pine text-white shadow-sm' : 'border border-stone-line bg-white text-ink-muted hover:bg-stone-soft hover:text-ink' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span class="inline-flex min-w-[20px] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-stone-soft text-ink' }}">
                            {{ $tab['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            @if ($letters->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-semibold text-ink">Tidak ada surat pada status ini</p>
                    <p class="mt-1 text-xs text-ink-muted">
                        @if (request()->filled('search'))
                            Tidak ditemukan surat yang cocok dengan kata kunci "{{ request('search') }}".
                        @elseif ($activeStatus === 'pending_approval')
                            Saat ini belum ada draf surat keluar yang menunggu persetujuan Ketua PD.
                        @else
                            Belum ada data surat yang tercatat pada kategori ini.
                        @endif
                    </p>
                </div>
            @else
                <div class="divide-y divide-stone-line">
                    @foreach ($letters as $letter)
                        @php
                            $badgeClass = $statusBadges[$letter->status] ?? 'bg-stone-soft text-ink-muted';
                        @endphp
                        <div class="flex flex-col gap-4 px-5 py-4 transition-colors duration-150 hover:bg-alabaster/60 md:flex-row md:items-center md:justify-between">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-pine">
                                        {{ $letter->letter_number ?: 'Belum bernomor' }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">
                                        {{ $letter->status_label }}
                                    </span>
                                    @if ($letter->letterType)
                                        <span class="rounded-full bg-stone-soft px-2.5 py-0.5 text-[11px] font-medium text-ink-muted">
                                            {{ $letter->letterType->code }} - {{ $letter->letterType->name }}
                                        </span>
                                    @endif
                                </div>

                                <h3 class="break-words text-sm font-semibold text-ink">
                                    {{ $letter->subject }}
                                </h3>

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-muted">
                                    <span>Kepada: <strong class="font-medium text-ink">{{ $letter->recipient_name }}</strong></span>
                                    <span>Diajukan oleh: {{ $letter->createdBy?->name ?? '-' }}</span>
                                    <span>Tanggal surat: {{ $letter->letter_date?->translatedFormat('d M Y') ?? '-' }}</span>
                                    @if ($letter->submitted_at)
                                        <span>Masuk antrean: {{ $letter->submitted_at->translatedFormat('d M Y, H:i') }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <a
                                    href="{{ route('surat-keluar.persetujuan.show', $letter) }}"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl px-4 text-sm font-semibold transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 md:w-auto {{ $letter->isPendingApproval() ? 'bg-brand text-white hover:bg-brand-hover' : 'border border-stone-line bg-white text-ink hover:bg-stone-soft' }}"
                                >
                                    {{ $letter->isPendingApproval() ? 'Tinjau & Proses' : 'Lihat Detail' }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($letters->hasPages())
                    <div class="border-t border-stone-line px-5 py-4">
                        {{ $letters->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>
