<x-guest-layout>
    <x-slot name="title">Atur Ulang Kata Sandi</x-slot>

    <div>
        <h1 class="text-2xl font-bold tracking-tight text-ink">Atur Ulang Kata Sandi</h1>
        <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">
            Buat kata sandi baru untuk akun Anda agar dapat kembali mengakses sistem.
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('password.store') }}"
        x-data="{ submitting: false }"
        @submit="submitting = true"
        @pageshow.window="submitting = false"
        class="mt-6 space-y-5"
    >
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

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
                    value="{{ old('email', $request->email) }}"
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

        <div x-data="{ show: false }">
            <label for="password" class="block text-sm font-semibold text-ink">
                Kata Sandi Baru
            </label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-muted" aria-hidden="true">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </span>
                <input
                    id="password"
                    type="password"
                    :type="show ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    class="block min-h-[46px] w-full rounded-xl border bg-[#FAF9F5] pl-10 pr-12 text-sm text-ink placeholder:text-[#627068] shadow-[inset_0_1px_2px_rgba(13,59,46,0.04)] transition-[background-color,border-color,box-shadow] duration-200 ease-spring focus:bg-white focus:outline-none focus:ring-2 {{ $errors->has('password') ? 'border-danger-border focus:border-danger-border focus:ring-danger-border/20' : 'border-[#8A8579] hover:border-ink-muted focus:border-pine focus:ring-pine/15' }}"
                />
                <button
                    type="button"
                    @click="show = !show"
                    :aria-pressed="show.toString()"
                    :aria-label="show ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'"
                    class="absolute inset-y-0 right-0 inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-r-xl text-ink-muted transition-colors duration-150 ease-spring hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-pine"
                >
                    <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg x-show="show" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587a2 2 0 002.828 2.826M9.363 5.365A9.466 9.466 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.956 9.956 0 01-4.132 5.411M6.228 6.228A9.953 9.953 0 002.458 12c1.274 4.057 5.064 7 9.542 7 1.38 0 2.695-.28 3.89-.785" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p id="password-error" role="alert" class="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-danger">
                    <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1.5 1.5 0 004.09 19h15.82a1.5 1.5 0 001.3-2.14l-7.5-13a1.5 1.5 0 00-2.6 0z" />
                    </svg>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div x-data="{ show: false }">
            <label for="password_confirmation" class="block text-sm font-semibold text-ink">
                Konfirmasi Kata Sandi Baru
            </label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-muted" aria-hidden="true">
                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </span>
                <input
                    id="password_confirmation"
                    type="password"
                    :type="show ? 'text' : 'password'"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi baru"
                    @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror
                    class="block min-h-[46px] w-full rounded-xl border bg-[#FAF9F5] pl-10 pr-12 text-sm text-ink placeholder:text-[#627068] shadow-[inset_0_1px_2px_rgba(13,59,46,0.04)] transition-[background-color,border-color,box-shadow] duration-200 ease-spring focus:bg-white focus:outline-none focus:ring-2 {{ $errors->has('password_confirmation') ? 'border-danger-border focus:border-danger-border focus:ring-danger-border/20' : 'border-[#8A8579] hover:border-ink-muted focus:border-pine focus:ring-pine/15' }}"
                />
                <button
                    type="button"
                    @click="show = !show"
                    :aria-pressed="show.toString()"
                    :aria-label="show ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                    class="absolute inset-y-0 right-0 inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-r-xl text-ink-muted transition-colors duration-150 ease-spring hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-pine"
                >
                    <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg x-show="show" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587a2 2 0 002.828 2.826M9.363 5.365A9.466 9.466 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.956 9.956 0 01-4.132 5.411M6.228 6.228A9.953 9.953 0 002.458 12c1.274 4.057 5.064 7 9.542 7 1.38 0 2.695-.28 3.89-.785" />
                    </svg>
                </button>
            </div>
            @error('password_confirmation')
                <p id="password-confirmation-error" role="alert" class="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-danger">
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
            <span x-show="!submitting">Simpan Kata Sandi Baru</span>
            <span x-show="submitting" x-cloak>Memproses...</span>
        </button>
    </form>
</x-guest-layout>
