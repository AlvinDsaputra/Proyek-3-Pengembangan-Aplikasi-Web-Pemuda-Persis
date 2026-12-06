<x-app-layout>
    <x-slot name="header">Edit Template Surat</x-slot>

    <div class="py-4">
        <div class="max-w-3xl mx-auto">
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <form method="POST" action="{{ route('surat-keluar.master.templates.update', $template) }}"
                      enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="letter_type_id" class="block text-sm font-medium text-ink">Jenis Surat <span class="text-red-600">*</span></label>
                        <select id="letter_type_id" name="letter_type_id" required
                                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                            @foreach ($letterTypes as $type)
                                <option value="{{ $type->id }}" {{ old('letter_type_id', $template->letter_type_id) == $type->id ? 'selected' : '' }}>
                                    {{ $type->code }} - {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('letter_type_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="name" class="block text-sm font-medium text-ink">Nama Template <span class="text-red-600">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $template->name) }}" required
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="default_subject" class="block text-sm font-medium text-ink">Perihal Default</label>
                        <input type="text" id="default_subject" name="default_subject"
                               value="{{ old('default_subject', $template->default_subject) }}"
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('default_subject') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- File template saat ini --}}
                    <div class="rounded-xl border border-stone-line bg-alabaster/50 p-4">
                        <p class="text-xs font-medium text-gray-500 uppercase mb-2">File Template Saat Ini</p>
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 text-sm text-ink">
                                <svg class="w-4 h-4 text-brand flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span class="font-medium">{{ $template->original_filename }}</span>
                            </div>
                            <a href="{{ route('surat-keluar.master.templates.download', $template) }}"
                               class="text-xs text-pine hover:underline font-medium">Unduh</a>
                        </div>
                        @if ($template->variables && count($template->variables) > 0)
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach ($template->variables as $var)
                                    <span class="px-2 py-0.5 bg-pine/10 text-pine text-xs font-mono rounded-full">
                                        &#123;&#123;{{ $var }}&#125;&#125;
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Ganti file (opsional) --}}
                    <div>
                        <label for="template_file" class="block text-sm font-medium text-ink">
                            Ganti File Template <span class="text-xs font-normal text-gray-500">(opsional)</span>
                        </label>
                        <input type="file" id="template_file" name="template_file" accept=".docx"
                               class="mt-1 block w-full text-sm text-ink border border-stone-line rounded-xl cursor-pointer bg-white
                                      file:mr-4 file:py-2 file:px-4 file:rounded-l-xl file:border-0
                                      file:text-sm file:font-medium file:bg-pine file:text-white
                                      hover:file:bg-pine-deep focus:outline-none">
                        <p class="mt-1 text-xs text-gray-500">
                            Kosongkan jika tidak ingin mengganti file. Format: <code class="font-mono bg-gray-100 px-1 rounded">.docx</code> &bull; Maks. 10 MB.
                        </p>
                        @error('template_file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" id="is_active" name="is_active" value="1"
                               {{ old('is_active', $template->is_active) ? 'checked' : '' }}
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
                            Perbarui
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
