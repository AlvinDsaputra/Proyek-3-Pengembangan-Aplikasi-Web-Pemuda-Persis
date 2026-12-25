<x-app-layout>
    <x-slot name="header">Unggah Dokumen</x-slot>

    <div class="py-4">
        <div class="max-w-2xl mx-auto">
            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 text-sm rounded-xl">{{ session('success') }}</div>
            @endif

            @if ($categories->isEmpty())
                <div class="mb-4 p-4 bg-yellow-100 text-yellow-800 text-sm rounded-xl">
                    Belum ada kategori dokumen.
                    @if (auth()->user()->hasPermission('dokumen.kategori.manage'))
                        <a href="{{ route('dokumen-aset.kategori.create') }}" class="font-medium underline">Tambahkan kategori dulu.</a>
                    @endif
                </div>
            @endif

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <form method="POST" action="{{ route('dokumen-aset.dokumen.store') }}" enctype="multipart/form-data" class="space-y-4"
                    x-data="{ sending: false }" @submit="sending = true">
                    @csrf

                    <div>
                        <label for="title" class="block text-sm font-medium text-ink">Judul Dokumen <span class="text-red-600">*</span></label>
                        <input type="text" id="title" name="title" value="{{ old('title') }}" required
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="type" class="block text-sm font-medium text-ink">Tipe Dokumen <span class="text-red-600">*</span></label>
                        <select id="type" name="type" required
                                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                            <option value="">-- Pilih tipe --</option>
                            @foreach ($types as $type)
                                <option value="{{ $type }}" @selected(old('type') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="document_category_id" class="block text-sm font-medium text-ink">Kategori <span class="text-red-600">*</span></label>
                        <select id="document_category_id" name="document_category_id" required
                                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                            <option value="">-- Pilih kategori --</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('document_category_id') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('document_category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="file" class="block text-sm font-medium text-ink">File Dokumen <span class="text-red-600">*</span></label>
                        <input type="file" id="file" name="file" required
                               accept=".pdf"
                               class="mt-1 w-full text-sm text-ink">
                        <p class="mt-1 text-xs text-gray-500">Format: PDF. Maksimal 10 MB.</p>
                        @error('file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('dokumen-aset.dokumen.index') }}"
                           class="px-4 py-2 bg-white text-ink text-sm font-medium rounded-xl border border-stone-line hover:bg-stone-50 transition-colors">
                            Batal
                        </a>
                        <button type="submit" :disabled="sending"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors disabled:cursor-not-allowed disabled:opacity-60">
                            <span x-text="sending ? 'Mengunggah...' : 'Unggah'">Unggah</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
