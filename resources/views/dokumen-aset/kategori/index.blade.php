<x-app-layout>
    <x-slot name="header">Kategori Dokumen</x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="text-lg font-semibold text-ink">Daftar Kategori Dokumen</h2>
                <div class="flex items-center gap-2">
                    <a href="{{ route('dokumen-aset.dokumen.index') }}"
                       class="px-4 py-2 bg-white text-ink text-sm font-medium rounded-xl border border-stone-line hover:bg-stone-50 transition-colors">
                        Kembali
                    </a>
                    <a href="{{ route('dokumen-aset.kategori.create') }}"
                    class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                        + Tambah Kategori
                    </a>
                </div>
            </div>

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 text-sm rounded-xl">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 p-4 bg-red-100 text-red-800 text-sm rounded-xl">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('dokumen-aset.kategori.index') }}" class="mb-4 flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari nama kategori..."
                       class="w-full max-w-sm rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                <button type="submit" class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                    Cari
                </button>
                @if (request('search'))
                    <a href="{{ route('dokumen-aset.kategori.index') }}"
                       class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                        Reset
                    </a>
                @endif
            </form>

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Kategori</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Jumlah Dokumen</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($categories as $category)
                                <tr class="hover:bg-alabaster/60">
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $category->name }}</td>
                                    <td class="px-6 py-4 text-center text-gray-600">{{ $category->documents_count }}</td>
                                    <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                                        <a href="{{ route('dokumen-aset.kategori.edit', $category) }}"
                                           class="text-sm font-medium text-pine hover:text-pine-deep hover:underline">Edit</a>
                                        <form method="POST" action="{{ route('dokumen-aset.kategori.destroy', $category) }}" class="inline"
                                              onsubmit="return confirm('Hapus kategori ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-800 hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-8 text-center text-gray-500">Belum ada kategori dokumen.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $categories->links() }}</div>
        </div>
    </div>
</x-app-layout>
