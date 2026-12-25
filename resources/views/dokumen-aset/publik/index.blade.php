<x-dokumen-publik-shell title="Dokumen Publik">
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="surface-card p-6 sm:p-8">
            <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">Dokumen Publik</h1>
            <p class="mt-2 max-w-2xl text-sm text-ink-muted">
                Dokumen resmi PD Pemuda Persis Kabupaten Bandung yang dapat dibaca oleh umum.
            </p>

            <form method="GET" class="mt-5 flex flex-wrap gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul dokumen..."
                       class="w-full max-w-sm rounded-xl border border-stone-line px-3 py-2 text-sm">
                <select name="category" class="rounded-xl border border-stone-line py-2 pl-3 pr-10 text-sm">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <button class="rounded-xl bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-pine-deep">Cari</button>
            </form>
        </div>

        @if ($documents->isEmpty())
            <div class="surface-card p-10 text-center">
                <p class="font-semibold text-ink">Belum ada dokumen publik</p>
                <p class="mt-1 text-sm text-ink-muted">Dokumen yang dipublikasikan akan tampil di halaman ini.</p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($documents as $document)
                    <div class="surface-card flex flex-col justify-between gap-4 p-5">
                        <div>
                            <div class="flex flex-wrap gap-2 text-xs">
                                <span class="rounded-full bg-stone-100 px-2.5 py-0.5 font-semibold text-stone-600">{{ $document->type }}</span>
                                @if ($document->category)
                                    <span class="rounded-full bg-green-50 px-2.5 py-0.5 font-semibold text-green-700">{{ $document->category->name }}</span>
                                @endif
                            </div>
                            <h2 class="mt-3 text-base font-semibold leading-snug text-ink">{{ $document->title }}</h2>
                            <p class="mt-1 text-xs text-ink-muted">{{ $document->created_at->locale('id')->translatedFormat('d F Y') }}</p>
                        </div>
                        <a href="{{ route('dokumen-publik.show', $document->id) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center justify-center rounded-xl bg-pine px-4 py-2 text-sm font-semibold text-white hover:bg-pine-deep">
                            Lihat
                        </a>
                        <a href="{{ route('dokumen-publik.download', $document->id) }}"
                            class="inline-flex items-center justify-center rounded-xl border border-stone-line bg-white px-4 py-2 text-sm font-medium text-ink transition-colors hover:bg-stone-50">
                            Unduh
                        </a>
                    </div>
                @endforeach
            </div>

            <div>{{ $documents->links() }}</div>
        @endif
    </div>
</x-dokumen-publik-shell>