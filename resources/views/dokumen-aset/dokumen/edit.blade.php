<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-ink">Ubah Dokumen</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl px-4">
            <form method="POST" action="{{ route('dokumen-aset.dokumen.update', $document) }}"
                  class="space-y-4 rounded-xl border border-stone-line bg-white p-6">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-ink">Judul</label>
                    <input type="text" name="title" value="{{ old('title', $document->title) }}"
                           class="mt-1 w-full rounded-xl border border-stone-line px-3 py-2">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink">Tipe</label>
                    <select name="type" class="mt-1 w-full rounded-xl border border-stone-line px-3 py-2">
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('type', $document->type) === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-ink">Kategori</label>
                    <select name="document_category_id" class="mt-1 w-full rounded-xl border border-stone-line px-3 py-2">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}"
                                @selected((int) old('document_category_id', $document->document_category_id) === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('document_category_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <p class="text-sm text-stone-500">
                    File: {{ $document->original_name }}. File tidak dapat diganti di sini;
                    kalau salah file, hapus dokumen lalu unggah ulang.
                </p>

                <div class="flex gap-2">
                    <button class="rounded-xl bg-pine px-4 py-2 text-white">Simpan</button>
                    <a href="{{ route('dokumen-aset.dokumen.index') }}"
                       class="rounded-xl border border-stone-line px-4 py-2">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>