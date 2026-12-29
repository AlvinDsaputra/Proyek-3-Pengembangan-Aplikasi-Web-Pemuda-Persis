<section aria-labelledby="profile-information-heading">
    <header class="border-b border-stone-line/80 pb-4">
        <h2 id="profile-information-heading" class="text-base font-bold tracking-tight text-ink">
            Informasi Akun
        </h2>
        <p class="mt-1 text-sm text-ink-muted">
            Perbarui nama lengkap, alamat email, Nomor Pokok Anggota (NPA), dan asal Pimpinan Cabang Anda.
        </p>
    </header>

    @if (Route::has('verification.send'))
        <form id="send-verification" method="post" action="{{ route('verification.send') }}">
            @csrf
        </form>
    @endif

    <form
        method="post"
        action="{{ route('profile.update') }}"
        x-data="{ submitting: false }"
        @submit="submitting = true"
        @pageshow.window="submitting = false"
        class="mt-6 space-y-5"
    >
        @csrf
        @method('patch')

        <div>
            <label for="name" class="block text-sm font-semibold text-ink">
                Nama Lengkap <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $user->name) }}"
                required
                autocomplete="name"
                placeholder="Nama lengkap sesuai data organisasi"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                class="mt-1.5 block min-h-[44px] w-full rounded-xl border {{ $errors->has('name') ? 'border-danger-border bg-danger-bg/30' : 'border-[#8E897B] bg-white' }} px-3.5 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25"
            >
            @error('name')
                <p id="name-error" role="alert" class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-ink">
                Alamat Email <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $user->email) }}"
                required
                autocomplete="username"
                placeholder="nama@domain.org"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="mt-1.5 block min-h-[44px] w-full rounded-xl border {{ $errors->has('email') ? 'border-danger-border bg-danger-bg/30' : 'border-[#8E897B] bg-white' }} px-3.5 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25"
            >
            @error('email')
                <p id="email-error" role="alert" class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
            @enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 rounded-xl border border-ochre-border/45 bg-ochre-bg px-3.5 py-3 text-xs text-ochre">
                    <p class="font-medium">Alamat email Anda belum diverifikasi.</p>
                    @if (Route::has('verification.send'))
                        <button
                            type="submit"
                            form="send-verification"
                            class="mt-1.5 inline-flex min-h-[44px] items-center rounded-lg px-2 font-semibold text-ochre underline underline-offset-2 transition-colors hover:bg-ochre/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ochre"
                        >
                            Kirim ulang tautan verifikasi email
                        </button>
                    @endif

                    @if (session('status') === 'verification-link-sent')
                        <p role="status" class="mt-1.5 font-semibold text-brand-ink">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="npa" class="block text-sm font-semibold text-ink">
                    Nomor Pokok Anggota (NPA)
                    @if ($isMemberOnly)
                        <span class="text-danger" aria-hidden="true">*</span>
                    @else
                        <span class="font-normal text-ink-muted">(Opsional)</span>
                    @endif
                </label>
                <input
                    id="npa"
                    name="npa"
                    type="text"
                    value="{{ old('npa', $user->npa) }}"
                    maxlength="50"
                    @if ($isMemberOnly) required @endif
                    placeholder="Contoh: 01.02.1234"
                    aria-describedby="npa-help @error('npa') npa-error @enderror"
                    @error('npa') aria-invalid="true" @enderror
                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border {{ $errors->has('npa') ? 'border-danger-border bg-danger-bg/30' : 'border-[#8E897B] bg-white' }} px-3.5 text-sm tabular-nums text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25"
                >
                <p id="npa-help" class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                    Tersinkronisasi otomatis pada draf surat keluar dan pendaftaran kegiatan.
                </p>
                @error('npa')
                    <p id="npa-error" role="alert" class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="asal_pc_code" class="block text-sm font-semibold text-ink">
                    Asal Pimpinan Cabang (PC)
                    @if ($isMemberOnly)
                        <span class="text-danger" aria-hidden="true">*</span>
                    @else
                        <span class="font-normal text-ink-muted">(Opsional)</span>
                    @endif
                </label>
                <select
                    id="asal_pc_code"
                    name="asal_pc_code"
                    @if ($isMemberOnly) required @endif
                    aria-describedby="asal-pc-help @error('asal_pc_code') asal-pc-error @enderror"
                    @error('asal_pc_code') aria-invalid="true" @enderror
                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border {{ $errors->has('asal_pc_code') ? 'border-danger-border bg-danger-bg/30' : 'border-[#8E897B] bg-white' }} px-3.5 text-sm text-ink transition-colors duration-150 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/25"
                >
                    <option value="">
                        {{ $isMemberOnly ? 'Pilih Pimpinan Cabang' : 'Tidak terikat PC (Opsional)' }}
                    </option>
                    @foreach ($branches as $branch)
                        <option
                            value="{{ $branch->code }}"
                            @selected((string) old('asal_pc_code', $user->asal_pc_code) === (string) $branch->code)
                        >
                            {{ $branch->name }} ({{ $branch->code }})
                        </option>
                    @endforeach
                </select>
                <p id="asal-pc-help" class="mt-1.5 text-xs leading-relaxed text-ink-muted">
                    {{ $isMemberOnly ? 'Wajib diisi untuk verifikasi pendaftaran kegiatan.' : 'Dapat dikosongkan untuk akun pengurus daerah atau admin.' }}
                </p>
                @error('asal_pc_code')
                    <p id="asal-pc-error" role="alert" class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-stone-line/80 pt-5">
            @if (session('status') === 'profile-updated' && ! session('photo_updated'))
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition.opacity.duration.200ms
                    x-init="setTimeout(() => show = false, 3500)"
                    role="status"
                    class="text-xs font-semibold text-brand-ink"
                >
                    Perubahan tersimpan.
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
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
            </button>
        </div>
    </form>
</section>
