<x-app-layout>
    <x-slot name="header">Surat Masuk</x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto">
            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 text-sm rounded-xl">{{ session('success') }}</div>
            @endif

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <form id="letter-filter" method="GET" action="{{ route('dokumen-aset.surat-masuk.index') }}"
                          class="grid flex-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label for="q" class="block text-xs font-medium text-ink">Cari</label>
                            <input type="text" id="q" name="q" value="{{ request('q') }}" placeholder="No. surat, pengirim, perihal"
                                   class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        </div>
                        <div>
                            <label for="status" class="block text-xs font-medium text-ink">Status</label>
                            <select id="status" name="status"
                                    class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                                <option value="">Semua</option>
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="category" class="block text-xs font-medium text-ink">Kategori</label>
                            <select id="category" name="category"
                                    class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                                <option value="">Semua</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>
                        <noscript>
                            <button type="submit" class="px-4 py-2 bg-pine text-white text-sm rounded-xl">Terapkan</button>
                        </noscript>
                    </form>

                    <div class="flex flex-wrap gap-2">
                        @can('report', \Modules\DokumenAset\Models\IncomingLetter::class)
                            <a href="{{ route('dokumen-aset.surat-masuk.rekap.index') }}"
                               class="inline-flex justify-center px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft transition-colors">
                                Rekap
                            </a>
                        @endcan
                        @can('create', \Modules\DokumenAset\Models\IncomingLetter::class)
                            <a href="{{ route('dokumen-aset.surat-masuk.create') }}"
                               class="inline-flex justify-center px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                                Catat Surat Masuk
                            </a>
                        @endcan
                    </div>
                </div>

                {{-- Bagian ini diganti dinamis oleh public/js/surat-masuk.js --}}
                <div id="letters-table" class="mt-6 transition-opacity">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-stone-line text-left text-xs uppercase text-ink-muted">
                                    <th class="py-2 pr-4 font-medium">No. Surat</th>
                                    <th class="py-2 pr-4 font-medium">Tanggal</th>
                                    <th class="py-2 pr-4 font-medium">Pengirim</th>
                                    <th class="py-2 pr-4 font-medium">Perihal</th>
                                    <th class="py-2 pr-4 font-medium">Kategori</th>
                                    <th class="py-2 pr-4 font-medium">Status</th>
                                    <th class="py-2 font-medium"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($letters as $letter)
                                    <tr class="border-b border-stone-line/60">
                                        <td class="py-3 pr-4 text-ink">{{ $letter->letter_number }}</td>
                                        <td class="py-3 pr-4 text-ink whitespace-nowrap">{{ $letter->received_date->format('d/m/Y') }}</td>
                                        <td class="py-3 pr-4 text-ink">{{ $letter->sender }}</td>
                                        <td class="py-3 pr-4 text-ink">{{ $letter->subject }}</td>
                                        <td class="py-3 pr-4 text-ink">{{ $letter->category }}</td>
                                        <td class="py-3 pr-4">@include('dokumen-aset.surat-masuk.partials.status-badge', ['status' => $letter->status])</td>
                                        <td class="py-3 text-right">
                                            <a href="{{ route('dokumen-aset.surat-masuk.show', $letter) }}"
                                               class="font-medium text-pine hover:underline">Detail</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-8 text-center text-ink-muted">Tidak ada surat masuk yang sesuai.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $letters->links() }}</div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/surat-masuk.js') }}" defer></script>
</x-app-layout>