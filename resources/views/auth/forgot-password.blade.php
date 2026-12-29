<x-guest-layout>
    <x-slot name="title">Lupa Kata Sandi</x-slot>

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">Lupa Kata Sandi</h1>
        <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">
            Masukkan alamat email yang terdaftar pada akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
        </p>
    </div>

    @if (session('status'))
        <div
            role="status"
            class="mt-5 flex items-start gap-2.5 rounded-xl border border-brand/25 bg-brand-soft px-3.5 py-3 text-sm font-medium text-brand-ink"
        >
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('password.email') }}"
        x-data="{ submitting: false }"
        @submit="submitting = true"
        @pageshow.window="submitting = false"
        class="mt-6 space-y-5"
    >
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-ink">
                Alamat Email
            </label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-muted" aria-hidden="true">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </span>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="nama@domain.com"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="block min-h-[46px] w-full rounded-xl border bg-[#FAF9F5] pl-10 pr-3.5 text-sm text-ink placeholder:text-[#627068] shadow-[inset_0_1px_2px_rgba(13,59,46,0.04)] transition-[background-color,border-color,box-shadow] duration-200 ease-spring focus:bg-white focus:outline-none focus:ring-2 {{ $errors->has('email') ? 'border-danger-border focus:border-danger-border focus:ring-danger-border/20' : 'border-[#8A8579] hover:border-ink-muted focus:border-pine focus:ring-pine/15' }}"
                />
            </div>
            @error('email')
                <p id="email-error" role="alert" class="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-danger">
                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1.5 1.5 0 004.09 19h15.82a1.5 1.5 0 001.3-2.14l-7.5-13a1.5 1.5 0 00-2.6 0z" />
                    </svg>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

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
            <span x-show="!submitting">Kirim Tautan Atur Ulang</span>
            <span x-show="submitting" x-cloak>Memproses...</span>
        </button>
    </form>

    <div class="mt-6 border-t border-stone-line pt-4 text-center">
        <a
            href="{{ route('login') }}"
            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-lg px-2.5 text-sm font-semibold text-pine transition-colors duration-150 hover:text-brand hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2"
        >
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            <span>Kembali ke halaman Masuk</span>
        </a>
    </div>
</x-guest-layout>
