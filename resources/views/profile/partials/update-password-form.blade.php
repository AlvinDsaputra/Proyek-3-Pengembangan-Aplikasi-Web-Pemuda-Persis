<section aria-labelledby="update-password-heading">
    <header class="border-b border-stone-line/80 pb-4">
        <h2 id="update-password-heading" class="text-base font-bold tracking-tight text-ink">
            Perbarui Kata Sandi
        </h2>
        <p class="mt-1 text-sm text-ink-muted">
            Gunakan kata sandi yang panjang dan unik agar akses akun Anda tetap terjaga.
        </p>
    </header>

    <form
        method="post"
        action="{{ route('password.update') }}"
        x-data="{
            showCurrent: false,
            showNew: false,
            showConfirm: false,
            submitting: false
        }"
        @submit="submitting = true"
        @pageshow.window="submitting = false"
        class="mt-6 space-y-5"
    >
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="block text-sm font-semibold text-ink">
                Kata Sandi Saat Ini <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <div class="relative mt-1.5">
                <input
                    id="update_password_current_password"
                    name="current_password"
                    :type="showCurrent ? 'text' : 'password'"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi saat ini"
                    @if ($errors->updatePassword->has('current_password'))
                        aria-invalid="true"
                        aria-describedby="current-password-error"
                    @endif
                    class="block min-h-[44px] w-full rounded-xl border {{ $errors->updatePassword->has('current_password') ? 'border-danger-border bg-danger-bg/30' : 'border-[#8E897B] bg-white' }} py-2.5 pl-3.5 pr-12 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25"
                >
                <button
                    type="button"
                    @click="showCurrent = !showCurrent"
                    :aria-pressed="showCurrent.toString()"
                    :aria-label="showCurrent ? 'Sembunyikan kata sandi saat ini' : 'Tampilkan kata sandi saat ini'"
                    class="absolute inset-y-0 right-0 inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-r-xl text-ink-muted transition-colors hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand"
                >
                    <svg x-show="!showCurrent" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showCurrent" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            @if ($errors->updatePassword->has('current_password'))
                <ul id="current-password-error" role="alert" class="mt-1.5 space-y-1 text-xs font-medium text-danger">
                    @foreach ($errors->updatePassword->get('current_password') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="update_password_password" class="block text-sm font-semibold text-ink">
                    Kata Sandi Baru <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <div class="relative mt-1.5">
                    <input
                        id="update_password_password"
                        name="password"
                        :type="showNew ? 'text' : 'password'"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        @if ($errors->updatePassword->has('password'))
                            aria-invalid="true"
                            aria-describedby="new-password-error"
                        @endif
                        class="block min-h-[44px] w-full rounded-xl border {{ $errors->updatePassword->has('password') ? 'border-danger-border bg-danger-bg/30' : 'border-[#8E897B] bg-white' }} py-2.5 pl-3.5 pr-12 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25"
                    >
                    <button
                        type="button"
                        @click="showNew = !showNew"
                        :aria-pressed="showNew.toString()"
                        :aria-label="showNew ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'"
                        class="absolute inset-y-0 right-0 inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-r-xl text-ink-muted transition-colors hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand"
                    >
                        <svg x-show="!showNew" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg x-show="showNew" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                @if ($errors->updatePassword->has('password'))
                    <ul id="new-password-error" role="alert" class="mt-1.5 space-y-1 text-xs font-medium text-danger">
                        @foreach ($errors->updatePassword->get('password') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <label for="update_password_password_confirmation" class="block text-sm font-semibold text-ink">
                    Konfirmasi Kata Sandi Baru <span class="text-danger" aria-hidden="true">*</span>
                </label>
                <div class="relative mt-1.5">
                    <input
                        id="update_password_password_confirmation"
                        name="password_confirmation"
                        :type="showConfirm ? 'text' : 'password'"
                        type="password"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        @if ($errors->updatePassword->has('password_confirmation'))
                            aria-invalid="true"
                            aria-describedby="confirm-password-error"
                        @endif
                        class="block min-h-[44px] w-full rounded-xl border {{ $errors->updatePassword->has('password_confirmation') ? 'border-danger-border bg-danger-bg/30' : 'border-[#8E897B] bg-white' }} py-2.5 pl-3.5 pr-12 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25"
                    >
                    <button
                        type="button"
                        @click="showConfirm = !showConfirm"
                        :aria-pressed="showConfirm.toString()"
                        :aria-label="showConfirm ? 'Sembunyikan konfirmasi kata sandi baru' : 'Tampilkan konfirmasi kata sandi baru'"
                        class="absolute inset-y-0 right-0 inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-r-xl text-ink-muted transition-colors hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand"
                    >
                        <svg x-show="!showConfirm" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg x-show="showConfirm" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                @if ($errors->updatePassword->has('password_confirmation'))
                    <ul id="confirm-password-error" role="alert" class="mt-1.5 space-y-1 text-xs font-medium text-danger">
                        @foreach ($errors->updatePassword->get('password_confirmation') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-stone-line/80 pt-5">
            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition.opacity.duration.200ms
                    x-init="setTimeout(() => show = false, 3500)"
                    role="status"
                    class="text-xs font-semibold text-brand-ink"
                >
                    Kata sandi tersimpan.
                </p>
            @endif

            <button
                type="submit"
                :disabled="submitting"
                :aria-busy="submitting ? 'true' : 'false'"
                class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-brand px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-[transform,background-color] duration-150 ease-spring hover:-translate-y-0.5 hover:bg-brand-hover active:translate-y-0 active:bg-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 disabled:opacity-60 disabled:hover:translate-y-0 sm:w-auto"
            >
                <svg
                    x-show="submitting"
                    x-cloak
                    class="h-4 w-4 shrink-0 motion-safe:animate-spin"
                    fill="none"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                    focusable="false"
                >
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Kata Sandi'">Simpan Kata Sandi</span>
            </button>
        </div>
    </form>
</section>
