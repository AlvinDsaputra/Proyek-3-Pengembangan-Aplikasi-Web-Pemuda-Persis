<x-app-layout>
    <x-slot name="header">Edit Draft Surat</x-slot>

    @php $currentTemplateId = old('letter_template_id', $letter->letter_template_id); @endphp

    <div class="py-4">
        <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <form method="POST" action="{{ route('surat-keluar.draf.update', $letter) }}" id="form-surat" class="space-y-5">
                    @csrf
                    @method('PUT')

                    {{-- Jenis Surat + Template --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="letter_type_id" class="block text-sm font-medium text-ink">Jenis Surat <span class="text-red-600">*</span></label>
                            <select id="letter_type_id" name="letter_type_id" required
                                    class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                                <option value="">-- Pilih Jenis Surat --</option>
                                @foreach ($letterTypes as $type)
                                    <option value="{{ $type->id }}" {{ old('letter_type_id', $letter->letter_type_id) == $type->id ? 'selected' : '' }}>
                                        {{ $type->code }} – {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('letter_type_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="letter_template_id" class="block text-sm font-medium text-ink">Template</label>
                            <select id="letter_template_id" name="letter_template_id"
                                    class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                                <option value="">-- Pilih Template (opsional) --</option>
                            </select>
                            @error('letter_template_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Variabel Template --}}
                    <div id="variables-section" class="hidden">
                        <p class="text-sm font-medium text-ink mb-2">Isi Variabel Template</p>
                        <div id="variables-fields" class="grid grid-cols-1 md:grid-cols-2 gap-3 p-4 bg-alabaster/50 rounded-xl border border-stone-line"></div>
                        <p class="mt-1 text-xs text-gray-500">Hanya variabel yang dipakai template ini yang ditampilkan. Nomor surat, tanggal, perihal, kepada, lampiran, serta nama ketua/sekretaris diisi otomatis.</p>
                    </div>

                    {{-- Tanggal & Kode Tujuan --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="letter_date" class="block text-sm font-medium text-ink">Tanggal Surat <span class="text-red-600">*</span></label>
                            <input type="date" id="letter_date" name="letter_date"
                                   value="{{ old('letter_date', $letter->letter_date->format('Y-m-d')) }}" required
                                   class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                            @error('letter_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="letter_destination_code_id" class="block text-sm font-medium text-ink">Kode Tujuan <span class="text-red-600">*</span></label>
                            <select id="letter_destination_code_id" name="letter_destination_code_id" required
                                    class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                                <option value="">-- Pilih Kode Tujuan --</option>
                                @foreach ($destinationCodes as $dc)
                                    <option value="{{ $dc->id }}" {{ old('letter_destination_code_id', $letter->letter_destination_code_id) == $dc->id ? 'selected' : '' }}>
                                        {{ $dc->code }} – {{ $dc->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('letter_destination_code_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Perihal --}}
                    <div>
                        <label for="subject" class="block text-sm font-medium text-ink">Perihal <span class="text-red-600">*</span></label>
                        <input type="text" id="subject" name="subject" value="{{ old('subject', $letter->subject) }}" required
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('subject') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Penerima --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="recipient_name" class="block text-sm font-medium text-ink">Kepada <span class="text-red-600">*</span></label>
                            <input type="text" id="recipient_name" name="recipient_name"
                                   value="{{ old('recipient_name', $letter->recipient_name) }}" required
                                   class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        </div>
                        <div>
                            <label for="attachment" class="block text-sm font-medium text-ink">Lampiran</label>
                            <input type="text" id="attachment" name="attachment"
                                   value="{{ old('attachment', $letter->attachment) }}"
                                   class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        </div>
                    </div>

                    {{-- Isi Surat (hanya tampil jika tidak pakai template) --}}
                    <div id="body-section" @if ($currentTemplateId) class="hidden" @endif>
                        <label for="body" class="block text-sm font-medium text-ink">Isi Surat <span class="text-red-600">*</span></label>
                        <textarea id="body" name="body" rows="10"
                                  @unless ($currentTemplateId) required @endunless
                                  class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine font-mono">{{ old('body', $letter->body) }}</textarea>
                        @error('body') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-gray-500">Isi badan surat secara manual, atau pilih template di atas untuk menggunakan template .docx.</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('surat-keluar.draf.show', $letter) }}"
                           class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                            Batal
                        </a>
                        <button type="submit"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Perbarui
                        </button>
                    </div>
                </form>
            </div>

            <div style="position: sticky; top: 1rem;">
                @include('surat-keluar.draf._preview-panel', ['live' => true, 'letterId' => $letter->id])
            </div>
        </div>
    </div>

    @include('surat-keluar.draf._template-fields-script', [
        'initialTemplateId' => $currentTemplateId,
        'initialValues'     => old('variables_data', $letter->variables_data ?? []),
    ])
</x-app-layout>
