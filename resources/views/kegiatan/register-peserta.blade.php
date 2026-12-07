<x-kegiatan-shell title="Registrasi Akun Peserta">
    <div class="mx-auto max-w-2xl space-y-6">
        {{-- Kartu Header --}}
        <div class="surface-card p-6 sm:p-8 bg-gradient-to-br from-white via-white to-brand-soft/40">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand-ink">
                <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                Pendaftaran Mandiri Anggota
            </span>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                Registrasi Akun Peserta
            </h1>
            <p class="mt-1.5 text-sm text-ink-muted">
                Daftarkan data diri beserta Nomor Pokok Anggota (NPA) dan asal Pimpinan Cabang (PC) Anda untuk mengikuti kegiatan PD Pemuda Persis Kabupaten Bandung.
            </p>
        </div>

        {{-- Kartu Form Registrasi --}}
        <div class="surface-card p-6 sm:p-8">
            <form method="POST" action="{{ route('kegiatan.register-peserta.store') }}" class="space-y-5">
                {{-- @csrf adalah token keamanan wajib Laravel untuk mencegah serangan pemalsuan form --}}
                @csrf

                {{-- Input Nama Lengkap --}}
                <div>
                    <label for="name" class="block text-sm font-semibold text-ink">
                        Nama Lengkap <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        placeholder="Masukkan nama lengkap sesuai KTA/identitas"
                        class="mt-1.5 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-brand focus:ring-brand"
                    >
                    @error('name')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Grid 2 Kolom: NPA & Asal Pimpinan Cabang --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    {{-- Input NPA --}}
                    <div>
                        <label for="npa" class="block text-sm font-semibold text-ink">
                            Nomor Pokok Anggota (NPA) <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="npa"
                            type="text"
                            name="npa"
                            value="{{ old('npa') }}"
                            required
                            placeholder="Contoh: 12.34.5678"
                            class="mt-1.5 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-brand focus:ring-brand"
                        >
                        @error('npa')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Dropdown 27 Pimpinan Cabang --}}
                    <div>
                        <label for="asal_pc_code" class="block text-sm font-semibold text-ink">
                            Asal Pimpinan Cabang (PC) <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="asal_pc_code"
                            name="asal_pc_code"
                            required
                            class="mt-1.5 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-brand focus:ring-brand"
                        >
                            <option value="">-- Pilih Pimpinan Cabang --</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->code }}" @selected(old('asal_pc_code') === $branch->code)>
                                    {{ $branch->name }} ({{ $branch->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('asal_pc_code')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Input Email --}}
                <div>
                    <label for="email" class="block text-sm font-semibold text-ink">
                        Alamat Email Aktif <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="nama@email.com"
                        class="mt-1.5 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-brand focus:ring-brand"
                    >
                    <p class="mt-1 text-xs text-ink-muted">Digunakan untuk login dan menerima email pengingat jadwal kegiatan.</p>
                    @error('email')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Grid 2 Kolom: Password & Konfirmasi Password --}}
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-sm font-semibold text-ink">
                            Password <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            placeholder="Minimal 8 karakter"
                            class="mt-1.5 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-brand focus:ring-brand"
                        >
                        @error('password')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-ink">
                            Konfirmasi Password <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            placeholder="Ulangi password"
                            class="mt-1.5 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-brand focus:ring-brand"
                        >
                    </div>
                </div>

                {{-- Tombol Aksi --}}
                <div class="flex flex-col-reverse items-center justify-between gap-3 border-t border-stone-line/80 pt-5 sm:flex-row">
                    <a
                        href="{{ route('login') }}"
                        class="text-sm font-medium text-ink-muted hover:text-brand transition-colors"
                    >
                        Sudah punya akun? Masuk di sini
                    </a>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-pine px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-pine-deep sm:w-auto"
                    >
                        Daftar Akun Peserta
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-kegiatan-shell>