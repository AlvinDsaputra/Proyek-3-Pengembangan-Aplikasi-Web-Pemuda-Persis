@php
    $editing = isset($targetUser);
    $selectedRoles = old('roles', $editing ? $targetUser->roles->pluck('slug')->all() : []);
    $isSelf = $editing && $targetUser->id === Auth::id();
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="block text-sm font-semibold text-ink">
            Nama Lengkap <span class="text-red-600">*</span>
        </label>
        <input
            id="name"
            name="name"
            type="text"
            required
            value="{{ old('name', $editing ? $targetUser->name : '') }}"
            placeholder="Masukkan nama lengkap pengurus atau anggota"
            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
        >
        @error('name')
            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="block text-sm font-semibold text-ink">
            Alamat Email <span class="text-red-600">*</span>
        </label>
        <input
            id="email"
            name="email"
            type="email"
            required
            value="{{ old('email', $editing ? $targetUser->email : '') }}"
            placeholder="nama@domain.org"
            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
        >
        @error('email')
            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="npa" class="block text-sm font-semibold text-ink">
            Nomor Pokok Anggota (NPA)
        </label>
        <input
            id="npa"
            name="npa"
            type="text"
            value="{{ old('npa', $editing ? $targetUser->npa : '') }}"
            placeholder="Contoh: 01.02.001"
            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm tabular-nums text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
        >
        <p class="mt-1 text-xs text-ink-muted">Dicantumkan otomatis pada blok pengesahan surat keluar untuk Ketua PD dan Sekretaris.</p>
        @error('npa')
            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="asal_pc_code" class="block text-sm font-semibold text-ink">
            Asal Pimpinan Cabang (PC)
        </label>
        <select
            id="asal_pc_code"
            name="asal_pc_code"
            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
        >
            <option value="">Tidak terikat cabang tertentu</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->code }}" @selected(old('asal_pc_code', $editing ? $targetUser->asal_pc_code : '') === $branch->code)>
                    {{ $branch->name }} ({{ $branch->code }})
                </option>
            @endforeach
        </select>
        @error('asal_pc_code')
            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <fieldset class="sm:col-span-2">
        <legend class="text-sm font-semibold text-ink">
            Peran Akses <span class="text-red-600">*</span>
        </legend>
        <p class="mt-0.5 text-xs text-ink-muted">
            Satu pengguna dapat memiliki satu atau lebih peran sesuai penugasan organisasi.
        </p>

        <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
            @foreach ($roles as $role)
                <label class="flex min-h-[52px] cursor-pointer items-start gap-3 rounded-xl border border-stone-line bg-white px-3.5 py-3 transition-colors hover:border-brand/40 hover:bg-alabaster/70">
                    <input
                        type="checkbox"
                        name="roles[]"
                        value="{{ $role->slug }}"
                        @checked(in_array($role->slug, $selectedRoles, true))
                        class="mt-0.5 h-4 w-4 rounded border-stone-line text-brand focus:ring-brand"
                    >
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-ink">{{ $role->name }}</span>
                        @if ($role->description)
                            <span class="mt-0.5 block text-xs leading-relaxed text-ink-muted">{{ $role->description }}</span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>
        @error('roles')
            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
        @error('roles.*')
            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </fieldset>

    <div>
        <label for="password" class="block text-sm font-semibold text-ink">
            Kata Sandi @unless ($editing) <span class="text-red-600">*</span> @endunless
        </label>
        <input
            id="password"
            name="password"
            type="password"
            @unless ($editing) required @endunless
            autocomplete="new-password"
            placeholder="{{ $editing ? 'Kosongkan jika tidak ingin mengubah' : 'Minimal 8 karakter' }}"
            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
        >
        @error('password')
            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="block text-sm font-semibold text-ink">
            Konfirmasi Kata Sandi @unless ($editing) <span class="text-red-600">*</span> @endunless
        </label>
        <input
            id="password_confirmation"
            name="password_confirmation"
            type="password"
            @unless ($editing) required @endunless
            autocomplete="new-password"
            placeholder="Ulangi kata sandi"
            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
        >
    </div>

    <div class="sm:col-span-2">
        <input type="hidden" name="is_active" value="{{ $isSelf ? '1' : '0' }}">
        <label class="inline-flex min-h-[44px] items-center gap-3 {{ $isSelf ? 'cursor-not-allowed opacity-70' : 'cursor-pointer' }}">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked((bool) old('is_active', $editing ? $targetUser->is_active : true))
                @disabled($isSelf)
                class="h-4 w-4 rounded border-stone-line text-brand focus:ring-brand"
            >
            <span class="text-sm font-medium text-ink">
                Akun aktif (dapat masuk ke sistem)
            </span>
        </label>
        @if ($isSelf)
            <p class="text-xs text-ink-muted">Status aktif akun Anda sendiri tidak dapat dimatikan dari formulir ini.</p>
        @endif
        @error('is_active')
            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
        @enderror
    </div>
</div>
