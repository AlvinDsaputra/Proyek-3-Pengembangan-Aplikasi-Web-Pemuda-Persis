<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-ink">Daftar Dokumen</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl px-4 space-y-4">

            @if (session('success'))
                <div class="rounded-xl bg-green-50 p-3 text-green-700">{{ session('success') }}</div>
            @endif
            @if ($bisaLihatArsip)
                <div class="flex gap-2 text-sm">
                    <a href="{{ route('dokumen-aset.dokumen.index') }}"
                    class="rounded-full border px-3 py-1 {{ $lihatArsip ? 'border-stone-line text-ink' : 'border-pine bg-pine text-white' }}">Aktif</a>
                    <a href="{{ route('dokumen-aset.dokumen.index', ['arsip' => 1]) }}"
                    class="rounded-full border px-3 py-1 {{ $lihatArsip ? 'border-pine bg-pine text-white' : 'border-stone-line text-ink' }}">Arsip</a>
                </div>
            @endif
            <form method="GET" class="flex flex-wrap gap-2">
                @if ($lihatArsip)
                    <input type="hidden" name="arsip" value="1">
                @endif
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul..."
                       class="rounded-xl border border-stone-line px-3 py-2">
                <select name="type" class="rounded-xl border border-stone-line py-2 pl-3 pr-10">
                    <option value="">Semua tipe</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                <select name="category" class="rounded-xl border border-stone-line py-2 pl-3 pr-10">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <button class="rounded-xl bg-pine px-4 py-2 text-white">Cari</button>
                @can('dokumen.kategori.manage')
                    <a href="{{ route('dokumen-aset.kategori.index') }}"
                       class="rounded-xl border border-stone-line bg-white px-4 py-2 text-ink hover:bg-stone-50">
                        Kelola Kategori
                    </a>
                @endcan
                @can('dokumen.report')
                    <a href="{{ route('dokumen-aset.dokumen.rekap.index') }}"
                       class="rounded-xl border border-stone-line bg-white px-4 py-2 text-ink hover:bg-stone-50">
                        Rekap
                    </a>
                @endcan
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
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documents as $document)
                            <tr class="border-t border-stone-line">
                                <td class="px-4 py-3">{{ $document->title }}</td>
                                <td class="px-4 py-3">{{ $document->type }}</td>
                                <td class="px-4 py-3">{{ $document->category->name }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col items-start gap-1 whitespace-nowrap">
                                        @if ($document->is_public)
                                            <span class="rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-pine">Publik</span>
                                        @else
                                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Privat</span>
                                        @endif

                                        @can('setVisibility', $document)
                                            <form method="POST" action="{{ route('dokumen-aset.dokumen.visibility', $document) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_public" value="{{ $document->is_public ? 0 : 1 }}">
                                                <button type="submit" class="text-xs text-stone-500 underline hover:text-pine">
                                                    {{ $document->is_public ? 'Jadikan privat' : 'Jadikan publik' }}
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                                <td class="px-4 py-3">{{ $document->uploader->name }}</td>
                                <td class="px-4 py-3">{{ $document->created_at->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-start gap-3 whitespace-nowrap">
                                        <a href="{{ route('dokumen-aset.dokumen.download', $document) }}"
                                        class="text-pine underline">Unduh</a>

                                        @can('update', $document)
                                            <a href="{{ route('dokumen-aset.dokumen.edit', $document) }}"
                                            class="text-pine underline">Edit</a>
                                        @endcan

                                        @can('archive', $document)
                                            <form method="POST" action="{{ route('dokumen-aset.dokumen.archive', $document) }}"
                                                onsubmit="return confirm('Arsipkan dokumen ini? Dokumen dikeluarkan dari daftar aktif, tetapi tetap tersimpan.')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-amber-700 underline">Arsipkan</button>
                                            </form>
                                        @endcan

                                        @can('restore', $document)
                                            <form method="POST" action="{{ route('dokumen-aset.dokumen.restore', $document) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-pine underline">Pulihkan</button>
                                            </form>
                                        @endcan
                                    </div>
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