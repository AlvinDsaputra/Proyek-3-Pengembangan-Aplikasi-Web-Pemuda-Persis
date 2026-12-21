<x-app-layout>
    <x-slot name="header">Rekap Aset</x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="text-lg font-semibold text-ink">Rekap Aset</h2>
                <a href="{{ route('dokumen-aset.aset.index') }}"
                   class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                    Kembali ke Daftar Aset
                </a>
            </div>

            <form method="GET" action="{{ route('dokumen-aset.aset.rekap') }}"
                  class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
                <div>
                    <label for="rekap-dari" class="block text-xs font-medium text-ink-muted">Perolehan dari</label>
                    <input type="date" id="rekap-dari" name="tanggal_dari" value="{{ request('tanggal_dari') }}"
                           class="mt-1 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                    @error('tanggal_dari') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="rekap-sampai" class="block text-xs font-medium text-ink-muted">Perolehan sampai</label>
                    <input type="date" id="rekap-sampai" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}"
                           class="mt-1 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                    @error('tanggal_sampai') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="rekap-type" class="block text-xs font-medium text-ink-muted">Jenis</label>
                    <select id="rekap-type" name="asset_type_id"
                            class="mt-1 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        <option value="Tercatat" @selected(request('status') !== 'Diarsipkan')>Tercatat</option>
                        <option value="Diarsipkan" @selected(request('status') === 'Diarsipkan')>Diarsipkan</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->id }}" @selected(request('asset_type_id') == $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="rekap-condition" class="block text-xs font-medium text-ink-muted">Kondisi</label>
                    <select id="rekap-condition" name="asset_condition_id"
                            class="mt-1 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        <option value="">Semua kondisi</option>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition->id }}" @selected(request('asset_condition_id') == $condition->id)>{{ $condition->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="rekap-status" class="block text-xs font-medium text-ink-muted">Status</label>
                    <select id="rekap-status" name="status"
                            class="mt-1 w-full rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                        <option value="">Semua aktif</option>
                        <option value="Tercatat" @selected(request('status') === 'Tercatat')>Tercatat</option>
                        <option value="Diperbarui" @selected(request('status') === 'Diperbarui')>Diperbarui</option>
                        <option value="Sudah Dihapus" @selected(request('status') === 'Sudah Dihapus')>Sudah Dihapus</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit"
                            class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                        Terapkan
                    </button>
                    @if (request()->hasAny(['tanggal_dari', 'tanggal_sampai', 'asset_type_id', 'asset_condition_id', 'status']))
                        <a href="{{ route('dokumen-aset.aset.rekap') }}"
                           class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No. Inventaris</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Aset</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jenis</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Perolehan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kondisi</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($asets as $aset)
                                <tr class="hover:bg-alabaster/60">
                                    <td class="px-6 py-4 font-mono font-semibold text-gray-900">{{ $aset->inventory_number }}</td>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $aset->name }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $aset->type->name ?? '-' }}</td>
                                    <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ $aset->acquired_at->format('d/m/Y') }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $aset->condition->name ?? '-' }}</td>
                                    <td class="px-6 py-4 text-right text-gray-900">
                                        {{ $aset->quantity !== null ? number_format($aset->quantity, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-aset-status-badge :status="$aset->status" />
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('dokumen-aset.aset.show', $aset) }}"
                                           class="text-sm font-medium text-pine hover:text-pine-deep hover:underline">
                                            Lihat
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                                        Tidak ada aset yang cocok dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ink-muted">Total {{ number_format($asets->total(), 0, ',', '.') }} aset</p>
                <div>{{ $asets->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
