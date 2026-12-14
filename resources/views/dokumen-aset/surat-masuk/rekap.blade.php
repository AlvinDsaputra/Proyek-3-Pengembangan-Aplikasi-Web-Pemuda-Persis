<x-app-layout>
    <x-slot name="header">Rekap Surat Masuk</x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto">
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <form method="GET" action="{{ route('dokumen-aset.surat-masuk.rekap.index') }}"
                      class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="date_from" class="block text-xs font-medium text-ink">Dari tanggal</label>
                        <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('date_from') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="date_to" class="block text-xs font-medium text-ink">Sampai tanggal</label>
                        <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        @error('date_to') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="category" class="block text-xs font-medium text-ink">Kategori</label>
                        <select id="category" name="category"
                                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                            <option value="">Semua</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected(($filters['category'] ?? null) === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status" class="block text-xs font-medium text-ink">Status</label>
                        <select id="status" name="status"
                                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                            <option value="">Semua</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
                        <button type="submit"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Terapkan
                        </button>
                        <a href="{{ route('dokumen-aset.surat-masuk.rekap.index') }}"
                           class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft transition-colors">Reset</a>
                        <a href="{{ route('dokumen-aset.surat-masuk.rekap.pdf', $filters) }}"
                           class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft transition-colors">
                            Ekspor PDF
                        </a>
                        <a href="{{ route('dokumen-aset.surat-masuk.index') }}"
                           class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft transition-colors">Kembali</a>
                    </div>
                </form>

                <p class="mt-6 text-sm text-ink-muted">Total: {{ $letters->count() }} surat</p>

                <div class="mt-2 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-stone-line text-left text-xs uppercase text-ink-muted">
                                <th class="py-2 pr-4 font-medium">No.</th>
                                <th class="py-2 pr-4 font-medium">No. Surat</th>
                                <th class="py-2 pr-4 font-medium">Tanggal</th>
                                <th class="py-2 pr-4 font-medium">Kategori</th>
                                <th class="py-2 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($letters as $letter)
                                <tr class="border-b border-stone-line/60">
                                    <td class="py-3 pr-4 text-ink">{{ $loop->iteration }}</td>
                                    <td class="py-3 pr-4 text-ink">{{ $letter->letter_number }}</td>
                                    <td class="py-3 pr-4 text-ink whitespace-nowrap">{{ $letter->received_date->format('d/m/Y') }}</td>
                                    <td class="py-3 pr-4 text-ink">{{ $letter->category }}</td>
                                    <td class="py-3">@include('dokumen-aset.surat-masuk.partials.status-badge', ['status' => $letter->status])</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-ink-muted">Tidak ada surat masuk yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>