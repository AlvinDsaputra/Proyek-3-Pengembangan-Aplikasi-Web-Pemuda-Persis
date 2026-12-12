{{-- Dipakai create & edit. Butuh: $letterTypes, $selected (id jenis surat, 'umum', atau null) --}}
@php $general = \Modules\SuratKeluar\Http\Requests\LetterTemplateRequest::GENERAL; @endphp
<select id="letter_type_id" name="letter_type_id" required
        class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
    <option value="" disabled {{ blank($selected) ? 'selected' : '' }}>-- Pilih Jenis Surat --</option>
    <option value="{{ $general }}" {{ (string) $selected === $general ? 'selected' : '' }}>
        Template Umum (semua jenis surat)
    </option>
    <optgroup label="Khusus jenis surat">
        @foreach ($letterTypes as $type)
            <option value="{{ $type->id }}" {{ (string) $selected === (string) $type->id ? 'selected' : '' }}>
                {{ $type->code }} - {{ $type->name }}
            </option>
        @endforeach
    </optgroup>
</select>
<p class="mt-1 text-xs text-gray-500">
    Template umum dipakai oleh jenis surat yang belum punya template khusus yang aktif.
    Biasanya berisi <code class="font-mono bg-gray-100 px-1 rounded">&#123;&#123;isi_surat&#125;&#125;</code> agar isinya bisa ditulis bebas oleh Sekretaris.
</p>
@error('letter_type_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
