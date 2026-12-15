<x-app-layout>
    <x-slot name="header">Tinjauan Persetujuan Surat</x-slot>

    @php
        $statusBadges = [
            'pending_approval' => 'bg-ochre-bg text-ochre border border-ochre-border/60',
            'revision_needed' => 'bg-danger-bg text-danger border border-danger/20',
            'approved' => 'bg-brand-soft text-brand-ink border border-brand/20',
            'final' => 'bg-brand-soft text-brand-ink border border-brand/20',
        ];
        $badgeClass = $statusBadges[$letter->status] ?? 'bg-stone-soft text-ink-muted';
        $isApprovedOrFinal = in_array($letter->status, ['approved', 'final'], true);
    @endphp

    <div class="mx-auto max-w-6xl space-y-6 pb-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('surat-keluar.persetujuan.index') }}"
                class="inline-flex min-h-[44px] items-center gap-2 rounded-xl border border-stone-line bg-white px-4 text-sm font-medium text-ink transition-colors duration-150 hover:bg-stone-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Antrean</span>
            </a>

            @if (Route::has('surat-keluar.approval-logs.index'))
                <a
                    href="{{ route('surat-keluar.approval-logs.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-xl border border-stone-line bg-white px-4 text-sm font-medium text-ink-muted transition-colors duration-150 hover:bg-stone-soft hover:text-ink"
                >
                    Lihat Semua Log Persetujuan
                </a>
            @endif
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-brand/25 bg-brand-soft px-4 py-3 text-sm font-medium text-brand-ink">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-danger/25 bg-danger-bg px-4 py-3 text-sm text-danger">
                <p class="font-semibold">Periksa kembali isian Anda:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            {{-- Kolom kiri: isi surat dan riwayat persetujuan --}}
            <div class="min-w-0 space-y-6 lg:col-span-7">
                <section class="surface-card overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-line px-6 py-5">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Nomor Surat</p>
                            <p class="mt-1 break-all font-mono text-base font-bold text-pine">
                                {{ $letter->letter_number ?? 'Belum bernomor' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if (! $isApprovedOrFinal)
                                <span class="rounded-full border border-stone-line bg-stone-soft px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-ink-muted">
                                    DRAF
                                </span>
                            @endif
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $badgeClass }}">
                                {{ $letter->status_label }}
                            </span>
                        </div>
                    </div>

                    @if ($letter->revision_note)
                        <div class="border-b border-danger/15 bg-danger-bg/70 px-6 py-4 text-sm text-danger">
                            <p class="text-xs font-bold uppercase tracking-wider">Catatan Revisi Terakhir</p>
                            <p class="mt-1 whitespace-pre-line leading-relaxed">{{ $letter->revision_note }}</p>
                        </div>
                    @endif

                    <div class="px-6 py-5">
                        <h2 class="text-sm font-semibold text-ink">Informasi Surat</h2>

                        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Perihal</dt>
                                <dd class="mt-1 break-words font-semibold text-ink">{{ $letter->subject }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Jenis Surat</dt>
                                <dd class="mt-1 text-ink">
                                    {{ $letter->letterType ? $letter->letterType->code . ' - ' . $letter->letterType->name : '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Tujuan Surat</dt>
                                <dd class="mt-1 text-ink">
                                    {{ $letter->letterDestinationCode ? $letter->letterDestinationCode->code . ' - ' . $letter->letterDestinationCode->name : '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Tanggal Surat</dt>
                                <dd class="mt-1 text-ink">{{ $letter->letter_date?->translatedFormat('d F Y') ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Periode</dt>
                                <dd class="mt-1 text-ink">{{ $letter->organizationalPeriod?->name ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Kepada</dt>
                                <dd class="mt-1 break-words text-ink">{{ $letter->recipient_name }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Template</dt>
                                <dd class="mt-1 text-ink">{{ $letter->letterTemplate?->name ?? 'Surat tanpa template' }}</dd>
                            </div>
                            @if (filled($letter->recipient_address))
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Alamat Penerima</dt>
                                    <dd class="mt-1 break-words text-ink">{{ $letter->recipient_address }}</dd>
                                </div>
                            @endif
                            @if (filled($letter->attachment) && $letter->attachment !== '-')
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Lampiran</dt>
                                    <dd class="mt-1 text-ink">{{ $letter->attachment }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Disusun Oleh</dt>
                                <dd class="mt-1 text-ink">{{ $letter->createdBy?->name ?? '-' }}</dd>
                            </div>
                            @if ($letter->submitted_at)
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-ink-muted">Waktu Diajukan</dt>
                                    <dd class="mt-1 text-ink">{{ $letter->submitted_at->translatedFormat('d M Y, H:i') }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                </section>

                @if ($letter->variables_data && count($letter->variables_data) > 0)
                    <section class="surface-card px-6 py-5">
                        <h2 class="text-sm font-semibold text-ink">Isian Variabel Template</h2>
                        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                            @foreach ($letter->variables_data as $key => $val)
                                @php $def = $variableDefs[$key] ?? null; @endphp
                                <div @class(['sm:col-span-2' => $def?->input_type === 'textarea'])>
                                    <dt class="text-xs font-medium text-ink-muted">
                                        {{ $def?->label ?? str_replace('_', ' ', $key) }}
                                    </dt>
                                    <dd class="mt-0.5 whitespace-pre-line break-words text-ink">{{ ($def ? $def->displayValue($val) : $val) ?: '-' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if (filled($letter->body))
                    <section class="surface-card px-6 py-5">
                        <h2 class="text-sm font-semibold text-ink">Isi Surat</h2>
                        <div class="mt-3 whitespace-pre-wrap break-words rounded-xl border border-stone-line bg-alabaster/70 p-4 font-serif text-sm leading-relaxed text-ink">{{ $letter->body }}</div>
                    </section>
                @endif

                @if ($previewHtml ?? null)
                    <section aria-label="Pratinjau surat resmi" class="min-w-0">
                        @include('surat-keluar.draf._preview-panel', ['live' => false, 'initialHtml' => $previewHtml])
                    </section>
                @endif

                <section class="surface-card px-6 py-5">
                    <h2 class="text-sm font-semibold text-ink">Riwayat Persetujuan</h2>

                    @if ($letter->approvalLogs->isEmpty())
                        <p class="mt-3 text-xs text-ink-muted">Belum ada catatan aktivitas persetujuan pada surat ini.</p>
                    @else
                        <ol class="mt-4 space-y-4 border-l border-stone-line pl-5">
                            @foreach ($letter->approvalLogs as $log)
                                <li class="relative">
                                    <span class="absolute -left-[25px] top-1.5 h-2.5 w-2.5 rounded-full bg-brand" aria-hidden="true"></span>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-xs font-semibold text-ink">
                                            {{ $log->action_label }}
                                            <span class="font-normal text-ink-muted">oleh {{ $log->user?->name ?? 'Sistem' }}</span>
                                        </p>
                                        <span class="text-[11px] tabular-nums text-ink-muted">
                                            {{ $log->created_at?->translatedFormat('d M Y, H:i') }}
                                        </span>
                                    </div>
                                    @if (filled($log->notes))
                                        <p class="mt-1 break-words rounded-lg bg-alabaster px-3 py-2 text-xs text-ink-muted">
                                            {{ $log->notes }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>

            {{-- Kolom kanan: panel keputusan Ketua PD --}}
            <aside aria-label="Panel keputusan Ketua PD" class="min-w-0 space-y-5 lg:col-span-5">
                @if ($letter->isPendingApproval())
                    <section class="surface-card overflow-hidden">
                        <div class="border-b border-stone-line bg-alabaster/70 px-6 py-4">
                            <h2 class="text-sm font-bold text-ink">Keputusan Ketua PD</h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Nomor surat tetap dipertahankan baik saat disetujui maupun ketika diminta revisi.
                            </p>
                        </div>

                        <div class="space-y-6 p-6">
                            {{-- Form Setujui --}}
                            <form
                                method="POST"
                                action="{{ route('surat-keluar.persetujuan.approve', $letter) }}"
                                class="space-y-3"
                            >
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label for="approval_note" class="block text-xs font-semibold text-ink">
                                        Catatan Persetujuan (opsional)
                                    </label>
                                    <input
                                        id="approval_note"
                                        type="text"
                                        name="approval_note"
                                        value="{{ old('approval_note') }}"
                                        maxlength="500"
                                        placeholder="Contoh: Disetujui sesuai agenda rapat PD"
                                        class="mt-1.5 min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25"
                                    >
                                </div>

                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-brand px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-brand-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                                >
                                    Setujui Surat
                                </button>
                            </form>

                            <div class="relative flex items-center py-1" aria-hidden="true">
                                <div class="w-full border-t border-stone-line"></div>
                                <span class="shrink-0 bg-white px-3 text-[11px] font-semibold uppercase tracking-wider text-ink-muted">atau</span>
                                <div class="w-full border-t border-stone-line"></div>
                            </div>

                            {{-- Form Minta Revisi --}}
                            <form
                                method="POST"
                                action="{{ route('surat-keluar.persetujuan.revision', $letter) }}"
                                class="space-y-3"
                            >
                                @csrf
                                @method('PATCH')

                                <div>
                                    <label for="revision_note" class="block text-xs font-semibold text-ink">
                                        Catatan Revisi <span class="text-danger">*</span>
                                    </label>
                                    <textarea
                                        id="revision_note"
                                        name="revision_note"
                                        rows="4"
                                        required
                                        minlength="5"
                                        maxlength="2000"
                                        placeholder="Jelaskan bagian surat yang perlu diperbaiki Sekretaris..."
                                        class="mt-1.5 w-full rounded-xl border border-stone-line bg-white px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-danger focus:outline-none focus:ring-2 focus:ring-danger/20"
                                    >{{ old('revision_note') }}</textarea>
                                    @error('revision_note')
                                        <p class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-danger/35 bg-danger-bg px-4 text-sm font-semibold text-danger transition-colors duration-150 hover:bg-danger hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2"
                                >
                                    Kirim Permintaan Revisi
                                </button>
                            </form>
                        </div>
                    </section>
                @else
                    <section class="surface-card p-6">
                        <h2 class="text-sm font-bold text-ink">Status Keputusan</h2>
                        @if ($isApprovedOrFinal)
                            <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                                Surat ini telah disetujui oleh <strong class="font-semibold text-ink">{{ $letter->approvedBy?->name ?? 'Ketua PD' }}</strong>
                                @if ($letter->approved_at)
                                    pada {{ $letter->approved_at->translatedFormat('d M Y, H:i') }}.
                                @endif
                            </p>

                            @can('downloadPdf', $letter)
                                <div class="mt-4 flex flex-wrap gap-2.5">
                                    <a
                                        href="{{ route('surat-keluar.draf.pdf', $letter) }}"
                                        class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-xl bg-brand px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-brand-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                                    >
                                        Unduh PDF Resmi
                                    </a>
                                    @if ($letter->letter_template_id)
                                        <a
                                            href="{{ route('surat-keluar.draf.docx', $letter) }}"
                                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-pine bg-white px-4 text-sm font-semibold text-pine transition-colors duration-150 hover:bg-pine/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine"
                                        >
                                            Unduh DOCX
                                        </a>
                                    @endif
                                </div>
                            @endcan
                        @elseif ($letter->status === 'revision_needed')
                            <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                                Permintaan revisi telah dikirim ke Sekretaris. Surat akan kembali masuk antrean setelah diperbaiki dan diajukan ulang dengan nomor surat yang sama.
                            </p>
                        @endif
                    </section>
                @endif
            </aside>
        </div>
    </div>
</x-app-layout>
