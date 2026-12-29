@php
    $resolvedTitle = isset($title) && trim(strip_tags((string) $title)) !== ''
        ? trim(strip_tags((string) $title)) . ' - PD Pemuda Persis Kabupaten Bandung'
        : 'PD Pemuda Persis Kabupaten Bandung';
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $resolvedTitle }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link
            rel="stylesheet"
            href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap"
            media="print"
            onload="this.media='all'"
        >
        <noscript>
            <link rel="stylesheet" href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap">
        </noscript>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-alabaster text-ink lg:bg-pine">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-xl focus:bg-brand focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-pine"
        >
            Langsung ke konten utama
        </a>

        <div class="flex min-h-dvh flex-col bg-alabaster lg:flex-row lg:bg-pine">
            <header class="relative overflow-hidden bg-gradient-to-b from-pine via-pine to-pine-deep text-white lg:flex lg:w-[410px] lg:shrink-0 lg:flex-col lg:justify-between xl:w-[460px]">
                <svg
                    aria-hidden="true"
                    focusable="false"
                    class="pointer-events-none absolute inset-y-0 right-0 hidden h-full w-40 text-white opacity-[0.06] lg:block"
                    viewBox="0 0 160 640"
                    fill="none"
                >
                    <defs>
                        <pattern id="pp-star-border" width="80" height="80" patternUnits="userSpaceOnUse">
                            <path
                                d="M40 8L49.4 26.6L68 16L57.4 34.6L76 44L57.4 53.4L68 72L49.4 61.4L40 80L30.6 61.4L12 72L22.6 53.4L4 44L22.6 34.6L12 16L30.6 26.6Z"
                                stroke="currentColor"
                                stroke-width="1.25"
                            />
                            <circle cx="40" cy="44" r="11" stroke="currentColor" stroke-width="1" />
                        </pattern>
                    </defs>
                    <rect width="160" height="640" fill="url(#pp-star-border)" />
                </svg>

                <svg
                    aria-hidden="true"
                    focusable="false"
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-3 w-full text-white opacity-[0.14] lg:hidden"
                    viewBox="0 0 360 12"
                    preserveAspectRatio="none"
                    fill="none"
                >
                    <path d="M0 11H360" stroke="currentColor" stroke-width="1" />
                    <path d="M0 6L12 11L24 6L36 11L48 6L60 11L72 6L84 11L96 6L108 11L120 6L132 11L144 6L156 11L168 6L180 11L192 6L204 11L216 6L228 11L240 6L252 11L264 6L276 11L288 6L300 11L312 6L324 11L336 6L348 11L360 6" stroke="currentColor" stroke-width="0.85" />
                </svg>

                <div class="relative z-10 px-4 py-4 sm:px-8 sm:py-5 lg:px-10 lg:pb-6 lg:pt-10">
                    <div class="flex items-center justify-between gap-4 lg:block">
                        <a
                            href="{{ Route::has('kegiatan.index') ? route('kegiatan.index') : url('/') }}"
                            class="group inline-flex min-w-0 items-center gap-3.5 rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-pine lg:gap-4"
                        >
                            <span class="squircle flex h-[68px] w-[68px] shrink-0 items-center justify-center rounded-2xl bg-white p-1.5 shadow-md ring-2 ring-white/25 transition-transform duration-200 ease-spring group-hover:-translate-y-0.5">
                                <img
                                    src="{{ asset('images/logo-pemuda-persis.png') }}"
                                    alt="Logo Pemuda Persis"
                                    width="64"
                                    height="64"
                                    fetchpriority="high"
                                    class="h-14 w-14 object-contain"
                                />
                            </span>

                            <span class="min-w-0">
                                <span class="block truncate text-base font-bold leading-snug tracking-tight text-white sm:text-lg">
                                    PD Pemuda Persis
                                </span>
                                <span class="mt-0.5 block truncate text-xs font-medium text-pine-text sm:text-sm">
                                    Kabupaten Bandung
                                </span>
                            </span>
                        </a>

                        @if (Route::has('kegiatan.index'))
                            <a
                                href="{{ route('kegiatan.index') }}"
                                class="hidden min-h-[44px] shrink-0 items-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition-colors duration-150 ease-spring hover:bg-white/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white sm:inline-flex lg:hidden"
                            >
                                <span>Katalog Kegiatan</span>
                            </a>
                        @endif
                    </div>

                    <p class="mt-3 hidden border-t border-white/10 pt-3 text-xs leading-relaxed text-pine-text sm:block lg:hidden">
                        Sistem administrasi Surat Keluar, Dokumen &amp; Aset, serta Kegiatan PD Pemuda Persis Kabupaten Bandung.
                    </p>

                    <div class="hidden lg:mt-10 lg:block">
                        <p class="text-xl font-bold leading-snug tracking-tight text-white">
                            Sistem Administrasi &amp; Kegiatan
                        </p>
                        <p class="mt-2.5 text-sm leading-relaxed text-pine-text">
                            Portal kerja terpadu bagi pengurus dan anggota PD Pemuda Persis Kabupaten Bandung untuk pengelolaan surat, arsip, dan agenda organisasi.
                        </p>

                        <dl class="mt-7 divide-y divide-white/10 border-y border-white/10">
                            <div class="py-3.5">
                                <dt class="text-xs font-semibold tracking-wide text-pine-subtle">Surat Keluar</dt>
                                <dd class="mt-1 text-sm leading-relaxed text-pine-text">
                                    Penyusunan draf surat, persetujuan berjenjang Ketua PD, penomoran otomatis, dan arsip digital.
                                </dd>
                            </div>
                            <div class="py-3.5">
                                <dt class="text-xs font-semibold tracking-wide text-pine-subtle">Dokumen &amp; Aset</dt>
                                <dd class="mt-1 text-sm leading-relaxed text-pine-text">
                                    Pencatatan surat masuk, pengelolaan arsip organisasi, serta pendataan aset daerah.
                                </dd>
                            </div>
                            <div class="py-3.5">
                                <dt class="text-xs font-semibold tracking-wide text-pine-subtle">Kegiatan</dt>
                                <dd class="mt-1 text-sm leading-relaxed text-pine-text">
                                    Katalog agenda, pendaftaran peserta, pencatatan presensi, evaluasi, dan laporan kegiatan.
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="relative z-10 hidden border-t border-white/10 px-10 py-5 lg:flex lg:items-center lg:justify-between lg:gap-4">
                    <p class="text-xs font-medium text-pine-subtle">PD Pemuda Persis Kab. Bandung</p>
                    <nav aria-label="Tautan publik" class="flex items-center gap-4">
                        @if (Route::has('kegiatan.index'))
                            <a
                                href="{{ route('kegiatan.index') }}"
                                class="inline-flex min-h-[44px] items-center text-xs font-medium text-pine-text transition-colors duration-150 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white rounded-md px-1"
                            >
                                Katalog Kegiatan
                            </a>
                        @endif
                        @if (Route::has('dokumen-publik.index'))
                            <a
                                href="{{ route('dokumen-publik.index') }}"
                                class="inline-flex min-h-[44px] items-center text-xs font-medium text-pine-text transition-colors duration-150 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white rounded-md px-1"
                            >
                                Dokumen Publik
                            </a>
                        @endif
                    </nav>
                </div>
            </header>

            <div class="flex min-w-0 flex-1 flex-col bg-alabaster lg:my-3 lg:mr-3 lg:rounded-[24px] lg:shadow-[0_0_0_1px_rgba(255,255,255,0.08),0_20px_44px_-20px_rgba(0,0,0,0.4)]">
                <main
                    id="main-content"
                    tabindex="-1"
                    class="flex flex-1 flex-col items-center justify-center px-4 py-7 pb-12 focus:outline-none sm:px-8 sm:py-10 lg:px-12 lg:py-10"
                >
                    <div class="surface-card w-full max-w-[448px] p-6 sm:p-8">
                        {{ $slot }}
                    </div>

                    <footer class="mt-6 w-full max-w-[448px] text-center text-xs text-ink-muted">
                        <p>&copy; {{ date('Y') }} PD Pemuda Persis Kabupaten Bandung</p>
                    </footer>
                </main>
            </div>
        </div>
    </body>
</html>
