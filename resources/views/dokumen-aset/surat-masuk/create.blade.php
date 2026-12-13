<x-app-layout>
    <x-slot name="header">Catat Surat Masuk</x-slot>

    <div class="py-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <form method="POST" action="{{ route('dokumen-aset.surat-masuk.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label for="letter_number" class="block text-sm font-medium text-ink">No. Surat <span class="text-red-600">*</span></label>
                        <input type="text" id="letter_number" name="letter_number" value="{{ old('letter_number') }}" required
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('letter_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="received_date" class="block text-sm font-medium text-ink">Tanggal <span class="text-red-600">*</span></label>
                        <input type="date" id="received_date" name="received_date" value="{{ old('received_date', now()->toDateString()) }}"
                               max="{{ now()->toDateString() }}" required
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('received_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sender" class="block text-sm font-medium text-ink">Pengirim <span class="text-red-600">*</span></label>
                        <input type="text" id="sender" name="sender" value="{{ old('sender') }}" required
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('sender') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="subject" class="block text-sm font-medium text-ink">Perihal <span class="text-red-600">*</span></label>
                        <input type="text" id="subject" name="subject" value="{{ old('subject') }}" required
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('subject') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-ink">Kategori <span class="text-red-600">*</span></label>
                        <input type="text" id="category" name="category" value="{{ old('category') }}" required list="category-list"
                               placeholder="Contoh: Undangan, Permohonan"
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        <datalist id="category-list">
                            @foreach ($categories as $category)
                                <option value="{{ $category }}"></option>
                            @endforeach
                        </datalist>
                        @error('category') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="file" class="block text-sm font-medium text-ink">File Surat <span class="text-red-600">*</span></label>
                        <input type="file" id="file" name="file" required accept=".pdf,.jpg,.jpeg,.png"
                               class="mt-1 w-full text-sm text-ink">
                        <p class="mt-1 text-xs text-gray-500">Format: PDF, JPG, PNG. Maksimal 5 MB.</p>
                        @error('file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('dokumen-aset.surat-masuk.index') }}"
                           class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft transition-colors">Batal</a>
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