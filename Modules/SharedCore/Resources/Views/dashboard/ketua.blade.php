@php
    $isSignatureReady = ! empty($hasSignature);
    $pendingApprovalCount = (int) ($pendingApprovalCount ?? 0);
    $pendingApprovalLetters = $pendingApprovalLetters ?? collect();
    $recentNotifications = $recentNotifications ?? collect();
    $unreadNotificationCount = (int) ($unreadNotificationCount ?? 0);

    $approvalSteps = [
        [
            'title' => 'Tinjau draf surat',
            'detail' => 'Periksa draf surat keluar yang diajukan Sekretaris.',
            'ready' => true,
        ],
        [
            'title' => 'Setujui atau minta revisi',
            'detail' => 'Terbitkan persetujuan surat atau kirim catatan perbaikan.',
            'ready' => true,
        ],
        [
            'title' => 'Bubuhkan tanda tangan',
            'detail' => $isSignatureReady
                ? 'Tanda tangan PNG Anda aktif dan siap dibubuhkan otomatis.'
                : 'Unggah tanda tangan PNG agar proses pengesahan dapat berjalan.',
            'ready' => $isSignatureReady,
        ],
        [
            'title' => 'Unduh PDF & pantau arsip',
            'detail' => 'Akses salinan PDF resmi serta rekap persuratan keluar.',
            'ready' => Route::has('surat-keluar.rekap.index'),
        ],
    ];

    $ketuaGroups = [
        [
            'heading' => 'Persuratan',
            'items' => [
                [
                    'label' => 'Persetujuan & Arsip Surat Keluar',
                    'href' => Route::has('surat-keluar.persetujuan.index') ? route('surat-keluar.persetujuan.index') : null,
                    'active' => Route::has('surat-keluar.persetujuan.index'),
                ],
                [
                    'label' => 'Rekap & Ringkasan Surat Keluar',
                    'href' => Route::has('surat-keluar.rekap.index') ? route('surat-keluar.rekap.index') : null,
                    'active' => Route::has('surat-keluar.rekap.index'),
                ],
                [
                    'label' => 'Log Persetujuan',
                    'href' => Route::has('surat-keluar.approval-logs.index') ? route('surat-keluar.approval-logs.index') : null,
                    'active' => Route::has('surat-keluar.approval-logs.index'),
                ],
            ],
        ],
        [
            'heading' => 'Pengawasan Bidang',
            'items' => [
                [
                    'label' => 'Dokumen & Arsip',
                    'href' => Route::has('dokumen-aset.dokumen.index') ? route('dokumen-aset.dokumen.index') : null,
                    'active' => Route::has('dokumen-aset.dokumen.index'),
                ],
                [
                    'label' => 'Aset Organisasi',
                    'href' => Route::has('dokumen-aset.aset.index') ? route('dokumen-aset.aset.index') : null,
                    'active' => Route::has('dokumen-aset.aset.index'),
                ],
                [
                    'label' => 'Pemantauan Kegiatan',
                    'href' => Route::has('kegiatan.monitoring.index') ? route('kegiatan.monitoring.index') : null,
                    'active' => Route::has('kegiatan.monitoring.index'),
                ],
                [
                    'label' => 'Laporan Kegiatan',
                    'href' => Route::has('kegiatan.reports.index') ? route('kegiatan.reports.index') : null,
                    'active' => Route::has('kegiatan.reports.index'),
                ],
            ],
        ],
    ];
@endphp

<div class="mx-auto max-w-6xl space-y-8 pb-8">
    <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12">
        <div class="min-w-0 space-y-5 lg:col-span-7">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-ink">
                    {{ $activePeriod ? 'Periode ' . $activePeriod->name : 'Belum ada periode kepengurusan aktif' }}
                </p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-ink">
                    Assalamu'alaikum, {{ $user->name }}
                </h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Meja pengesahan surat keluar dan pemantauan kinerja bidang.
                </p>
            </div>

            @include('shared-core::dashboard.partials.signature-status-card', [
                'cardTitle' => 'Tanda Tangan Ketua PD',
                'user' => $user,
                'signature' => $signature,
                'hasSignature' => $hasSignature,
                'signatureUrl' => $signatureUrl,
                'signatureHistoryCount' => $signatureHistoryCount,
            ])
        </div>

        <aside aria-label="Alur pengesahan surat" class="min-w-0 lg:col-span-5 lg:pt-2">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Alur Pengesahan Surat</h2>

            <ol class="relative mt-5 ml-3.5 space-y-6 border-l border-stone-line pl-7">
                @foreach ($approvalSteps as $index => $step)
                    <li class="relative">
                        <span
                            class="absolute -left-[43px] top-0 flex h-7 w-7 items-center justify-center rounded-full border text-xs font-bold tabular-nums {{ $step['ready'] ? 'border-brand bg-brand-soft text-brand-ink' : 'border-stone-line bg-white text-pine' }}"
                            aria-hidden="true"
                        >
                            {{ $index + 1 }}
                        </span>
                        <p class="text-sm font-semibold text-ink">{{ $step['title'] }}</p>
                        <p class="mt-0.5 text-sm leading-relaxed text-ink-muted">{{ $step['detail'] }}</p>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <section aria-label="Antrean persetujuan surat keluar" class="surface-card min-w-0 overflow-hidden lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-line px-6 py-4">
                <div class="flex items-center gap-2.5">
                    <h2 class="text-sm font-bold text-ink">Antrean Persetujuan Surat</h2>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums {{ $pendingApprovalCount > 0 ? 'bg-ochre-bg text-ochre' : 'bg-stone-soft text-ink-muted' }}">
                        {{ $pendingApprovalCount }} menunggu
                    </span>
                </div>

                @if (Route::has('surat-keluar.persetujuan.index'))
                    <a
                        href="{{ route('surat-keluar.persetujuan.index') }}"
                        class="inline-flex min-h-[44px] items-center gap-1 text-xs font-semibold text-brand-ink hover:underline"
                    >
                        Buka Antrean
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                @endif
            </div>

            @if ($pendingApprovalLetters->isEmpty())
                <div class="px-6 py-8 text-center">
                    <p class="text-sm font-medium text-ink">Belum ada surat menunggu persetujuan</p>
                    <p class="mt-1 text-xs text-ink-muted">Draf surat yang diajukan Sekretaris akan muncul otomatis di sini.</p>
                </div>
            @else
                <div class="divide-y divide-stone-line">
                    @foreach ($pendingApprovalLetters as $letter)
                        <a
                            href="{{ route('surat-keluar.persetujuan.show', $letter) }}"
                            class="group flex min-h-[60px] flex-col gap-2 px-6 py-4 transition-colors duration-150 hover:bg-alabaster/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-pine">{{ $letter->letter_number ?? 'Belum bernomor' }}</span>
                                    @if ($letter->letterType)
                                        <span class="rounded-full bg-stone-soft px-2 py-0.5 text-[11px] font-medium text-ink-muted">{{ $letter->letterType->code }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 truncate text-sm font-semibold text-ink transition-colors group-hover:text-brand-ink">{{ $letter->subject }}</p>
                                <p class="mt-0.5 text-xs text-ink-muted">
                                    Oleh {{ $letter->createdBy?->name ?? '-' }}
                                    @if ($letter->submitted_at)
                                        &middot; {{ $letter->submitted_at->diffForHumans() }}
                                    @endif
                                </p>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-brand-ink">
                                Tinjau
                                <svg class="h-3.5 w-3.5 transition-transform duration-150 ease-spring group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section aria-label="Notifikasi terbaru Ketua PD" class="surface-card min-w-0 overflow-hidden lg:col-span-5">
            <div class="flex items-center justify-between gap-3 border-b border-stone-line px-5 py-4">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-ink">Notifikasi Terbaru</h2>
                    @if ($unreadNotificationCount > 0)
                        <span class="rounded-full bg-brand-soft px-2 py-0.5 text-[11px] font-bold tabular-nums text-brand-ink">
                            {{ $unreadNotificationCount }} baru
                        </span>
                    @endif
                </div>

                @if (Route::has('notifications.index'))
                    <a
                        href="{{ route('notifications.index') }}"
                        class="inline-flex min-h-[44px] items-center text-xs font-semibold text-brand-ink hover:underline"
                    >
                        Semua
                    </a>
                @endif
            </div>

            @if ($recentNotifications->isEmpty())
                <div class="px-5 py-8 text-center">
                    <p class="text-xs font-medium text-ink-muted">Belum ada notifikasi masuk.</p>
                </div>
            @else
                <div class="divide-y divide-stone-line">
                    @foreach ($recentNotifications as $notif)
                        <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                            @csrf
                            <button
                                type="submit"
                                class="flex min-h-[48px] w-full items-start gap-3 px-5 py-3.5 text-left transition-colors duration-150 hover:bg-alabaster/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand {{ is_null($notif->read_at) ? 'bg-brand-soft/30' : '' }}"
                            >
                                <span
                                    class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ is_null($notif->read_at) ? 'bg-brand' : 'bg-stone-line' }}"
                                    aria-hidden="true"
                                ></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-xs font-semibold text-ink">{{ $notif->title }}</span>
                                    <span class="mt-0.5 block line-clamp-2 text-xs text-ink-muted">{{ $notif->body }}</span>
                                    @if ($notif->created_at)
                                        <span class="mt-1 block text-[11px] text-ink-muted">{{ $notif->created_at->diffForHumans() }}</span>
                                    @endif
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section aria-label="Akses modul Ketua PD" class="surface-card min-w-0 overflow-hidden">
        <div class="grid grid-cols-1 divide-y divide-stone-line md:grid-cols-2 md:divide-x md:divide-y-0">
            @foreach ($ketuaGroups as $group)
                <div class="min-w-0">
                    <div class="border-b border-stone-line bg-alabaster/70 px-6 py-3">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">{{ $group['heading'] }}</h2>
                    </div>

                    <div class="divide-y divide-stone-line">
                        @foreach ($group['items'] as $item)
                            @if ($item['active'] && ! empty($item['href']))
                                <a
                                    href="{{ $item['href'] }}"
                                    class="group flex min-h-[48px] items-center justify-between gap-3 px-6 py-3.5 text-sm font-medium text-ink transition-colors duration-150 hover:bg-alabaster/80 hover:text-brand-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand"
                                >
                                    <span>{{ $item['label'] }}</span>
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-brand-ink">
                                        Buka
                                        <svg class="h-3.5 w-3.5 transition-transform duration-150 ease-spring group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </span>
                                </a>
                            @else
                                {{-- TODO: aktifkan saat route modul tersedia --}}
                                <div aria-disabled="true" class="flex min-h-[48px] items-center justify-between gap-3 px-6 py-3.5 text-sm text-ink-muted">
                                    <span>{{ $item['label'] }}</span>
                                    <span class="rounded-full bg-stone-soft px-2.5 py-0.5 text-xs font-medium text-ink-muted">Segera</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
