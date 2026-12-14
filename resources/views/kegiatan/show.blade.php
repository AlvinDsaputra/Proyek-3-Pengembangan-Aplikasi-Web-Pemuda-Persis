<x-kegiatan-shell :title="$activity->name">
    <div class="mx-auto max-w-4xl space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl bg-brand-soft p-4 text-brand-ink">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-ink-muted">
            <a href="{{ route('kegiatan.index') }}" class="inline-flex items-center gap-1.5 font-medium text-brand hover:text-brand-hover">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Katalog Kegiatan
            </a>
        </nav>

        {{-- Card Detail Utama --}}
        <article class="surface-card overflow-hidden">
            {{-- Header Banner --}}
            <div class="relative overflow-hidden border-b border-stone-line bg-gradient-to-br from-pine to-pine-deep p-6 text-white sm:p-8 {{ $activity->bannerUrl() ? 'min-h-[220px]' : '' }}">
                @if ($activity->bannerUrl())
                    <img
                        src="{{ $activity->bannerUrl() }}"
                        alt=""
                        aria-hidden="true"
                        data-activity-banner
                        class="absolute inset-0 h-full w-full object-cover"
                    >
                    <div class="absolute inset-0 bg-gradient-to-r from-pine/95 via-pine/85 to-pine/40" aria-hidden="true"></div>
                @endif

                <div class="relative flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-pine-text">
                        {{ $activity->department?->name ?? 'Bidang Umum' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand-ink">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                        Status: {{ $activity->registrationStatusLabel() }}
                    </span>
                </div>

                <h1 class="relative mt-4 text-2xl font-bold leading-snug text-white sm:text-3xl">
                    {{ $activity->name }}
                </h1>
            </div>

            {{-- Konten Detail --}}
            @php
                $primarySession = $activity->sessions->first();
                $displayStart = $primarySession?->start_datetime ?? $activity->start_datetime;
                $displayEnd = $primarySession?->end_datetime ?? $activity->end_datetime;
                $displayLocation = $primarySession?->location
                    ?: ($primarySession?->mode === 'online' ? 'Daring (online)' : $activity->location);
            @endphp
            <div class="grid grid-cols-1 gap-6 p-6 sm:p-8 lg:grid-cols-3">
                {{-- Kolom Kiri: Deskripsi --}}
                <div class="space-y-4 lg:col-span-2">
                    <h2 class="text-base font-bold text-ink">Deskripsi &amp; Informasi Acara</h2>
                    <div class="prose prose-sm max-w-none whitespace-pre-line leading-relaxed text-ink-muted">
                        {{ $activity->description ?: 'Belum ada deskripsi tambahan untuk kegiatan ini.' }}
                    </div>

                    @if ($activity->status === 'cancelled')
                        <div role="status" class="rounded-xl bg-red-50 p-4 text-red-800">
                            Kegiatan dibatalkan. {{ $activity->cancellation_reason }}
                        </div>
                    @endif
                    @if ($registration)
                        <div role="status" class="rounded-xl bg-brand-soft p-4 text-brand-ink">
                            <p class="font-semibold">Status pendaftaran: {{ $registration->statusLabel() }}</p>
                            <p class="mt-1 text-sm">{{ $registration->name }} · NPA {{ $registration->npa }}</p>
                            @if ($registration->cancellation_reason)
                                <p class="mt-1 text-sm">Alasan pembatalan: {{ $registration->cancellation_reason }}</p>
                            @endif
                        </div>
                    @endif
                    <section class="space-y-3" aria-label="Sesi kegiatan">
                        <h2 class="text-base font-bold text-ink">Sesi kegiatan</h2>
                        @forelse ($activity->sessions as $session)
                            <div class="rounded-xl border border-stone-line p-4">
                                <h3 class="font-semibold text-ink">{{ $session->name }} · {{ $session->modeLabel() }}</h3>
                                <p class="mt-1 text-sm text-ink-muted">{{ $session->start_datetime->format('d/m/Y H:i') }}@if ($session->end_datetime) – {{ $session->end_datetime->format('d/m/Y H:i') }}@endif WIB</p>
                                @if ($session->mode === 'offline')
                                    <p class="mt-1 text-sm">{{ $session->location }}</p>
                                @elseif ($registration?->status === 'registered' && $activity->status !== 'cancelled' && preg_match('/^https?:\\/\\//i', $session->meeting_url ?? ''))
                                    <a href="{{ $session->meeting_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-brand underline">Buka tautan meeting</a>
                                    <p class="mt-1 text-xs text-ink-muted">Kehadiran dicatat oleh Bidang Administrasi berdasarkan laporan platform meeting.</p>
                                @endif
                                @if ($registration?->status === 'registered')
                                    <p class="mt-2 text-sm font-semibold">Kehadiran: {{ $registration->attendances->firstWhere('activity_session_id', $session->id)?->statusLabel() ?? 'Belum diputuskan' }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-ink-muted">Jadwal sesi belum tersedia. Pendaftaran belum dibuka.</p>
                        @endforelse
                    </section>
                    @if ($registration && in_array($registration->status, ['registered', 'waitlisted'], true) && $activity->cancellationIsOpen())
                        @can('kegiatan-register')
                            <form method="POST" action="{{ route('kegiatan.registrations.cancel', $activity) }}" class="space-y-3 rounded-xl border border-stone-line p-4">
                                @csrf
                                <label for="cancellation_reason" class="block text-sm font-semibold">Alasan pembatalan</label>
                                <textarea id="cancellation_reason" name="cancellation_reason" required maxlength="2000" rows="2" class="w-full rounded-xl border-stone-line">{{ old('cancellation_reason') }}</textarea>
                                <button class="rounded-xl border border-red-200 px-4 py-2 text-sm font-semibold text-red-800">Batalkan pendaftaran saya</button>
                                <p class="text-xs text-ink-muted">Pembatalan langsung berlaku. Kursi yang kosong diberikan kepada peserta berikutnya di daftar tunggu.</p>
                            </form>
                        @endcan
                    @endif
                </div>

                {{-- Kolom Kanan: Info Teknis & Aksi --}}
                <aside class="space-y-5 rounded-2xl border border-stone-line bg-alabaster p-5">
                    <dl class="space-y-4 text-sm">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Waktu Pelaksanaan</dt>
                            <dd class="mt-1 font-semibold text-ink">
                                {{ $displayStart->locale('id')->translatedFormat('l, d F Y') }}
                            </dd>
                            <dd class="text-ink-muted">
                                Pukul {{ $displayStart->format('H:i') }}
                                @if ($displayEnd)
                                    &ndash; {{ $displayEnd->format('H:i') }}
                                @endif
                                WIB
                            </dd>
                            <dd class="mt-1 text-xs text-ink-muted">
                                {{ $primarySession?->modeLabel() ?? 'Mode belum ditetapkan' }}
                                @if ($activity->sessions->count() > 1)
                                    · {{ $activity->sessions->count() }} sesi
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Lokasi</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $displayLocation }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Pemateri / Narasumber</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $activity->speaker_name ?: '-' }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Narahubung (CP)</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $activity->contact_person ?: '-' }}</dd>
                        </div>

                        <div class="border-t border-stone-line pt-4">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Kuota Tersedia</dt>
                            <dd class="mt-1 text-xl font-bold text-pine">
                                {{ $activity->remainingQuota() . ' dari ' . $activity->quota . ' Peserta' }}
                            </dd>
                            <dd class="mt-1 text-sm text-ink-muted">{{ $activity->active_registrations_count }} pendaftar aktif</dd>
                        </div>
                    </dl>

                    @if ($activity->registrationDeadline())
                        <p class="text-sm text-ink-muted">Batas daftar dan batal: {{ $activity->registrationDeadline()->subSecond()->format('d/m/Y H:i') }} WIB.</p>
                    @endif
                    @if (! $activity->registrationIsOpen())
                        <button disabled class="w-full rounded-xl bg-stone-soft px-4 py-3 text-sm text-ink-muted">Pendaftaran tidak dibuka</button>
                    @elseif ($registration && $registration->status !== 'cancelled')
                        <button disabled class="w-full rounded-xl bg-stone-soft px-4 py-3 text-sm text-ink-muted">{{ $registration->statusLabel() }}</button>
                    @else
                       @guest
                            <a href="{{ route('kegiatan.registration.login', $activity) }}" class="block rounded-xl bg-brand px-4 py-3 text-center text-sm font-semibold text-white hover:bg-brand-hover">Masuk untuk Daftar Kegiatan (1-Klik)</a>
                            <a href="{{ route('register-peserta.create') }}" class="block text-center text-sm text-brand underline">Belum punya akun peserta? Daftar akun</a>
                        @else
                            @can('kegiatan-register')
                                <form method="POST" action="{{ route('kegiatan.registrations.store', $activity) }}" x-data="{ submitting: false }" @submit="submitting = true">
                                    @csrf
                                    <button type="submit" :disabled="submitting" class="min-h-[44px] w-full rounded-xl bg-brand px-4 py-3 text-sm font-semibold text-white hover:bg-brand-hover disabled:opacity-60">
                                        <span x-show="! submitting">{{ $activity->remainingQuota() === 0 ? 'Masuk Daftar Tunggu (1-Klik)' : 'Daftar Kegiatan (1-Klik)' }}</span>
                                        <span x-show="submitting" x-cloak>Mendaftarkan...</span>
                                    </button>
                                </form>
                            @else
                                <p class="rounded-xl bg-stone-soft p-3 text-sm text-ink-muted">Pendaftaran hanya tersedia untuk akun peserta aktif.</p>
                            @endcan
                        @endguest
                    @endif
                    @if ($activity->registrationIsOpen() && $activity->remainingQuota() === 0)
                        <p class="text-sm text-ink-muted">Kuota penuh. Pendaftaran tetap tersedia melalui daftar tunggu.</p>
                    @endif

                    <p class="text-center text-xs text-ink-muted">
                        Pendaftaran tanpa formulir ulang bagi anggota yang sudah login.
                    </p>
                </aside>
            </div>
        </article>
    </div>
</x-kegiatan-shell>
