<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-ink">Rekap Dokumen</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-6xl px-4 space-y-4">

            @if ($errors->any())
                <div class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('dokumen-aset.dokumen.rekap.index') }}"
                  class="surface-card grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Dari tanggal</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                           class="w-full rounded-xl border border-stone-line px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Sampai tanggal</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                           class="w-full rounded-xl border border-stone-line px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Kategori</label>
                    <select name="category" class="w-full rounded-xl border border-stone-line py-2 pl-3 pr-10 text-sm">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Tipe</label>
                    <select name="type" class="w-full rounded-xl border border-stone-line py-2 pl-3 pr-10 text-sm">
                        <option value="">Semua tipe</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(($filters['type'] ?? null) === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Akses</label>
                    <select name="access" class="w-full rounded-xl border border-stone-line py-2 pl-3 pr-10 text-sm">
                        <option value="">Semua akses</option>
                        @foreach ($accesses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['access'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
                    <select name="status" class="w-full rounded-xl border border-stone-line py-2 pl-3 pr-10 text-sm">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-3">
                    <button class="rounded-xl bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-pine-deep">Terapkan</button>
                    <a href="{{ route('dokumen-aset.dokumen.rekap.index') }}"
                       class="rounded-xl border border-stone-line bg-white px-4 py-2 text-sm text-ink hover:bg-stone-50">Reset</a>
                    <a href="{{ route('dokumen-aset.dokumen.rekap.excel', $filters) }}"
                       class="rounded-xl border border-stone-line bg-white px-4 py-2 text-sm font-medium text-ink hover:bg-stone-50 sm:ml-auto">
                        Ekspor Excel
                    </a>
                    <a href="{{ route('dokumen-aset.dokumen.index') }}"
                       class="rounded-xl border border-stone-line bg-white px-4 py-2 text-sm text-ink hover:bg-stone-50">Kembali</a>
                </div>
            </form>

            <p class="text-sm text-ink-muted">Total: <span class="font-semibold text-ink">{{ $documents->count() }}</span> dokumen</p>

            <div class="overflow-x-auto rounded-xl border border-stone-line bg-white">
                <table class="min-w-full text-sm">
                    <thead class="bg-stone-50 text-left text-xs uppercase text-ink-muted">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Judul</th>
                            <th class="px-4 py-3">Tipe</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Tanggal Diunggah</th>
                            <th class="px-4 py-3">Akses</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-line">
                        @forelse ($documents as $document)
                            <tr>
                                <td class="px-4 py-3">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ $document->title }}</td>
                                <td class="px-4 py-3">{{ $document->type }}</td>
                                <td class="px-4 py-3">{{ $document->category?->name ?? '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $document->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    @if ($document->is_public)
                                        <span class="rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700">Publik</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Privat</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($document->status === \Modules\DokumenAset\Models\Document::STATUS_DIARSIPKAN)
                                        <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-stone-600">Diarsipkan</span>
                                    @else
                                        <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">Tercatat</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-ink-muted">Tidak ada dokumen yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>