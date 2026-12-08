<x-app-layout>
    <x-slot name="header">Tambah Template Surat</x-slot>

    <div class="py-4">
        <div class="max-w-3xl mx-auto">
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <form method="POST" action="{{ route('surat-keluar.master.templates.store') }}"
                      enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label for="letter_type_id" class="block text-sm font-medium text-ink">Jenis Surat <span class="text-red-600">*</span></label>
                        <select id="letter_type_id" name="letter_type_id" required
                                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                            <option value="">-- Pilih Jenis Surat --</option>
                            @foreach ($letterTypes as $type)
                                <option value="{{ $type->id }}" {{ old('letter_type_id') == $type->id ? 'selected' : '' }}>
                                    {{ $type->code }} - {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('letter_type_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="name" class="block text-sm font-medium text-ink">Nama Template <span class="text-red-600">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}"
                               placeholder="Contoh: Undangan Rapat Pleno Tasykil" required
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="default_subject" class="block text-sm font-medium text-ink">Perihal Default</label>
                        <input type="text" id="default_subject" name="default_subject" value="{{ old('default_subject') }}"
                               placeholder="Contoh: Undangan Rapat Pleno PD Pemuda Persis"
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('default_subject') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="template_file" class="block text-sm font-medium text-ink">
                            File Template (.docx) <span class="text-red-600">*</span>
                        </label>
                        <div class="mt-1 flex items-center gap-3">
                            <input type="file" id="template_file" name="template_file" accept=".docx" required
                                   class="block w-full text-sm text-ink border border-stone-line rounded-xl cursor-pointer bg-white
                                          file:mr-4 file:py-2 file:px-4 file:rounded-l-xl file:border-0
                                          file:text-sm file:font-medium file:bg-pine file:text-white
                                          hover:file:bg-pine-deep focus:outline-none">
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            Format: <code class="font-mono bg-gray-100 px-1 rounded">.docx</code> &bull; Maks. 10 MB &bull;
                            Gunakan <code class="font-mono bg-gray-100 px-1 rounded">&#123;&#123;nama_variabel&#125;&#125;</code> sebagai placeholder di dalam dokumen Word.
                            Setiap placeholder harus terdaftar di
                            <a href="{{ route('surat-keluar.master.variables.index') }}" target="_blank" class="text-pine hover:underline">Master Variabel</a>.
                        </p>
                        @error('template_file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" id="is_active" name="is_active" value="1"
                               {{ old('is_active', true) ? 'checked' : '' }}
                               class="rounded border-stone-line text-pine focus:ring-pine">
                        <label for="is_active" class="ml-2 text-sm text-ink">Aktif digunakan</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('surat-keluar.master.templates.index') }}"
                           class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                            Batal
                        </a>
                        <button type="submit"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
