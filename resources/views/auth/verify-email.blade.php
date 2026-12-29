<x-guest-layout>
    <x-slot name="title">Verifikasi Email</x-slot>

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">Verifikasi Alamat Email</h1>
        <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">
            Periksa kotak masuk email Anda dan klik tautan verifikasi yang telah kami kirim. Jika email belum diterima, kirim ulang tautan verifikasi baru melalui tombol di bawah ini.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div
            role="status"
            class="mt-5 flex items-start gap-2.5 rounded-xl border border-brand/25 bg-brand-soft px-3.5 py-3 text-sm font-medium text-brand-ink"
        >
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Tautan verifikasi baru telah dikirim ke alamat email yang terdaftar pada akun Anda.</span>
        </div>
    @endif

    <div class="mt-6 space-y-4">
        <form
            method="POST"
            action="{{ route('verification.send') }}"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            @pageshow.window="submitting = false"
        >
            @csrf

            <button
                type="submit"
                :disabled="submitting"
                :aria-busy="submitting.toString()"
                class="inline-flex min-h-[46px] w-full items-center justify-center gap-2 rounded-xl bg-pine px-5 py-2.5 text-sm font-semibold text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.18),0_4px_12px_-2px_rgba(13,59,46,0.35)] transition-[transform,background-color,box-shadow] duration-200 ease-spring hover:-translate-y-0.5 hover:bg-pine-deep hover:shadow-[inset_0_1px_0_rgba(255,255,255,0.22),0_8px_18px_-4px_rgba(13,59,46,0.4)] active:translate-y-0 active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 disabled:translate-y-0 disabled:opacity-75"
            >
                <svg x-show="submitting" x-cloak class="h-4 w-4 motion-safe:animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3.5" />
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" />
                </svg>
                <span x-show="!submitting">Kirim Ulang Email Verifikasi</span>
                <span x-show="submitting" x-cloak>Memproses...</span>
            </button>
        </form>

        <div class="border-t border-stone-line pt-4 text-center">
            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl px-4 text-sm font-medium text-ink-muted transition-colors duration-150 ease-spring hover:bg-stone-soft hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2"
                >
                    Keluar dari Akun
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
