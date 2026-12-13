@use('Modules\SuratKeluar\Models\LetterVariable')
@php
    $variable ??= null;
    $isInput = ! $variable || $variable->isInput();
@endphp

<div>
    <label for="key" class="block text-sm font-medium text-ink">Kode Variabel <span class="text-red-600">*</span></label>
    @if ($variable)
        <p class="mt-1 rounded-xl border border-stone-line bg-alabaster/60 px-3 py-2 font-mono text-sm text-ink">&#123;&#123;{{ $variable->key }}&#125;&#125;</p>
        <p class="mt-1 text-xs text-gray-500">Kode tidak dapat diubah karena sudah dirujuk oleh file template .docx.</p>
    @else
        <input type="text" id="key" name="key" value="{{ old('key') }}" required maxlength="64"
               placeholder="Contoh: nama_kegiatan"
               class="mt-1 w-full rounded-xl border-stone-line font-mono text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
        <p class="mt-1 text-xs text-gray-500">Huruf kecil, angka, dan garis bawah. Tulis di Word sebagai <code class="font-mono bg-gray-100 px-1 rounded">&#123;&#123;nama_kegiatan&#125;&#125;</code>.</p>
        @error('key') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    @endif
</div>

<div>
    <label for="label" class="block text-sm font-medium text-ink">Label di Form <span class="text-red-600">*</span></label>
    <input type="text" id="label" name="label" value="{{ old('label', $variable?->label) }}" required maxlength="100"
           placeholder="Contoh: Nama Kegiatan"
           class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
    @error('label') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="group" class="block text-sm font-medium text-ink">Kelompok <span class="text-red-600">*</span></label>
        <select id="group" name="group" required
                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
            @foreach (LetterVariable::GROUPS as $value => $label)
                <option value="{{ $value }}" {{ old('group', $variable?->group ?? 'isi') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('group') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    @if ($isInput)
        <div>
            <label for="input_type" class="block text-sm font-medium text-ink">Tipe Input <span class="text-red-600">*</span></label>
            <select id="input_type" name="input_type" required
                    class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                @foreach (LetterVariable::INPUT_TYPES as $value => $label)
                    <option value="{{ $value }}" {{ old('input_type', $variable?->input_type ?? 'text') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            @error('input_type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    @else
        <input type="hidden" name="input_type" value="{{ $variable->input_type }}">
        <div>
            <p class="block text-sm font-medium text-ink">Sumber Nilai</p>
            <p class="mt-1 rounded-xl border border-stone-line bg-alabaster/60 px-3 py-2 text-sm text-ink">
                {{ LetterVariable::SOURCES[$variable->source] }}
            </p>
        </div>
    @endif
</div>

@if ($isInput)
    <div>
        <label for="placeholder" class="block text-sm font-medium text-ink">Contoh Isian</label>
        <input type="text" id="placeholder" name="placeholder" value="{{ old('placeholder', $variable?->placeholder) }}" maxlength="150"
               placeholder="Contoh: Pukul 09.00 WIB s.d. selesai"
               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
        <p class="mt-1 text-xs text-gray-500">Ditampilkan samar di dalam kolom isian sebagai petunjuk bagi Sekretaris.</p>
        @error('placeholder') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label for="max_length" class="block text-sm font-medium text-ink">Batas Karakter</label>
            <input type="number" id="max_length" name="max_length" value="{{ old('max_length', $variable?->max_length) }}" min="1" max="2000"
                   placeholder="Kosongkan jika tanpa batas"
                   class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
            <p class="mt-1 text-xs text-gray-500">Membatasi panjang isian agar tidak meluber di surat.</p>
            @error('max_length') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center md:pt-7">
            <input type="checkbox" id="is_required" name="is_required" value="1"
                   {{ old('is_required', $variable?->is_required ?? true) ? 'checked' : '' }}
                   class="rounded border-stone-line text-pine focus:ring-pine">
            <label for="is_required" class="ml-2 text-sm text-ink">Wajib diisi</label>
        </div>
    </div>
@endif
