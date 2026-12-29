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
    <body class="flex min-h-dvh flex-col bg-alabaster font-sans text-ink antialiased">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-xl focus:bg-pine focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-md focus:outline-none focus:ring-2 focus:ring-pine focus:ring-offset-2 focus:ring-offset-alabaster"
        >
            Langsung ke konten utama
        </a>

        <header class="px-4 pt-4 sm:px-6 sm:pt-5">
            <nav
                aria-label="Navigasi publik"
                class="mx-auto flex max-w-[920px] items-center justify-between gap-3 rounded-full border border-stone-line bg-white/95 py-2 pl-2.5 pr-2.5 shadow-[0_2px_12px_-4px_rgba(13,59,46,0.08)] backdrop-blur-md sm:pl-3.5"
            >
                <a
                    href="{{ Route::has('kegiatan.index') ? route('kegiatan.index') : url('/') }}"
                    class="group inline-flex min-h-[44px] min-w-0 items-center gap-2.5 rounded-full pr-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 sm:gap-3"
                >
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-pine p-1 shadow-sm ring-1 ring-pine/15 transition-transform duration-200 ease-spring group-hover:-translate-y-0.5">
                        <img
                            src="{{ asset('images/logo-pemuda-persis.png') }}"
                            alt="Logo Pemuda Persis"
                            width="36"
                            height="36"
                            fetchpriority="high"
                            class="h-full w-full object-contain"
                        />
                    </span>

                    <span class="min-w-0">
                        <span class="block truncate text-sm font-bold leading-tight text-ink">
                            PD Pemuda Persis
                        </span>
                        <span class="block truncate text-xs leading-tight text-ink-muted">
                            Kabupaten Bandung
                        </span>
                    </span>
                </a>

                <div class="flex shrink-0 items-center gap-1 sm:gap-1.5">
                    @if (Route::has('kegiatan.index'))
                        <a
                            href="{{ route('kegiatan.index') }}"
                            class="inline-flex min-h-[44px] items-center rounded-full px-3.5 py-2 text-xs font-semibold text-ink transition-colors duration-150 ease-spring hover:bg-stone-soft hover:text-pine active:bg-stone-line/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine sm:px-4 sm:text-sm"
                        >
                            Kegiatan
                        </a>
                    @endif

                    @if (Route::has('dokumen-publik.index'))
                        <a
                            href="{{ route('dokumen-publik.index') }}"
                            class="hidden min-h-[44px] items-center rounded-full px-4 py-2 text-sm font-medium text-ink transition-colors duration-150 ease-spring hover:bg-stone-soft hover:text-pine active:bg-stone-line/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine sm:inline-flex"
                        >
                            Dokumen
                        </a>
                    @endif
                </div>
            </nav>
        </header>

        <main
            id="main-content"
            tabindex="-1"
            class="mx-auto flex w-full max-w-[920px] flex-1 flex-col items-center justify-center px-4 py-6 focus:outline-none sm:px-6 sm:py-8"
        >
            <div class="squircle w-full max-w-[420px] rounded-[26px] border border-stone-line bg-white p-6 shadow-[0_1px_3px_rgba(13,59,46,0.05),0_22px_48px_-20px_rgba(13,59,46,0.14)] sm:p-8 lg:grid lg:max-w-[920px] lg:grid-cols-12 lg:gap-2.5 lg:p-2.5">
                <div
                    class="squircle relative hidden overflow-hidden rounded-[20px] bg-pine p-8 text-white lg:col-span-6 lg:flex lg:flex-col lg:justify-between xl:p-9"
                    style="background-image: radial-gradient(120% 90% at 15% 10%, rgba(22, 107, 80, 0.42) 0%, rgba(13, 59, 46, 0) 62%);"
                >
                    <div class="flex items-center gap-4">
                        <span class="squircle flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white/[0.09] p-2 ring-1 ring-white/15">
                            <img
                                src="{{ asset('images/logo-pemuda-persis.png') }}"
                                alt=""
                                aria-hidden="true"
                                width="56"
                                height="56"
                                class="h-full w-full object-contain"
                            />
                        </span>

                        <div class="min-w-0">
                            <p class="text-base font-bold leading-snug text-white">
                                PD Pemuda Persis
                            </p>
                            <p class="mt-0.5 text-xs font-medium text-pine-text">
                                Pimpinan Daerah Kabupaten Bandung
                            </p>
                        </div>
                    </div>

                    <div class="my-8">
                        <p class="text-[22px] font-bold leading-snug tracking-tight text-white">
                            Portal Administrasi, Arsip, dan Kegiatan Daerah
                        </p>
                        <p class="mt-3 text-sm leading-relaxed text-pine-text">
                            Ruang kerja terpadu pengurus dan anggota untuk menyusun surat resmi, mengelola dokumen serta inventaris aset, dan memantau agenda kegiatan organisasi.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-lg bg-white/[0.09] px-3 py-1.5 text-xs font-medium text-pine-text ring-1 ring-white/10">
                            Persuratan Resmi
                        </span>
                        <span class="rounded-lg bg-white/[0.09] px-3 py-1.5 text-xs font-medium text-pine-text ring-1 ring-white/10">
                            Dokumen &amp; Aset
                        </span>
                        <span class="rounded-lg bg-white/[0.09] px-3 py-1.5 text-xs font-medium text-pine-text ring-1 ring-white/10">
                            Agenda Kegiatan
                        </span>
                    </div>
                </div>

                <div class="lg:col-span-6 lg:flex lg:flex-col lg:justify-center lg:px-8 lg:py-7 xl:px-9">
                    {{ $slot }}
                </div>
            </div>
        </main>

        <footer class="px-4 pb-5 text-center text-xs text-ink-muted">
            <p>&copy; {{ date('Y') }} PD Pemuda Persis Kabupaten Bandung</p>
        </footer>
    </body>
</html>
