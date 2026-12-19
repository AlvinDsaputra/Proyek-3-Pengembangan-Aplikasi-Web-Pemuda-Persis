<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-ink">Daftar Dokumen</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl px-4 space-y-4">

            @if (session('success'))
                <div class="rounded-xl bg-green-50 p-3 text-green-700">{{ session('success') }}</div>
            @endif

            <form method="GET" class="flex flex-wrap gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul..."
                       class="rounded-xl border border-stone-line px-3 py-2">
                <select name="type" class="rounded-xl border border-stone-line px-3 py-2">
                    <option value="">Semua tipe</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                <select name="category" class="rounded-xl border border-stone-line px-3 py-2">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <button class="rounded-xl bg-pine px-4 py-2 text-white">Cari</button>
                @can('dokumen.create')
                    <a href="{{ route('dokumen-aset.dokumen.create') }}"
                       class="ml-auto rounded-xl border border-pine px-4 py-2 text-pine">Unggah Dokumen</a>
                @endcan
            </form>

            <div class="overflow-x-auto rounded-xl border border-stone-line bg-white">
                <table class="min-w-full text-sm">
                    <thead class="bg-stone-50 text-left text-ink">
                        <tr>
                            <th class="px-4 py-3">Judul</th>
                            <th class="px-4 py-3">Tipe</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Akses</th>
                            <th class="px-4 py-3">Pengunggah</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documents as $document)
                            <tr class="border-t border-stone-line">
                                <td class="px-4 py-3">{{ $document->title }}</td>
                                <td class="px-4 py-3">{{ $document->type }}</td>
                                <td class="px-4 py-3">{{ $document->category->name }}</td>
                                <td class="px-4 py-3">
                                    {{ $document->is_public ? 'Publik' : 'Privat' }}
                                    @can('setVisibility', $document)
                                        <form method="POST" action="{{ route('dokumen-aset.dokumen.visibility', $document) }}" class="mt-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_public" value="{{ $document->is_public ? 0 : 1 }}">
                                            <button class="text-xs text-pine underline">
                                                {{ $document->is_public ? 'Jadikan Privat' : 'Jadikan Publik' }}
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                                <td class="px-4 py-3">{{ $document->uploader->name }}</td>
                                <td class="px-4 py-3">{{ $document->created_at->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('dokumen-aset.dokumen.download', $document) }}"
                                       class="text-pine underline">Unduh</a>
                                    @can('update', $document)
                                        <a href="{{ route('dokumen-aset.dokumen.edit', $document) }}" class="ml-3 text-pine underline">Edit</a>
                                    @endcan
                                    @can('delete', $document)
                                        <form method="POST" action="{{ route('dokumen-aset.dokumen.destroy', $document) }}"
                                            onsubmit="return confirm('Hapus dokumen ini? Dokumen tidak akan tampil lagi di daftar.')"
                                            class="ml-3 inline">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-red-600 underline">Hapus</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-stone-500">Belum ada dokumen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $documents->links() }}
        </div>
    </div>
</x-app-layout>