<div class="bg-white shadow-sm border border-stone-line/80 rounded-xl overflow-hidden">
    {{-- overflow-x-auto hanya jaga-jaga untuk layar sangat sempit, di laptop tabel muat tanpa geser --}}
    <div class="overflow-x-auto">
        <table class="w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-3 text-center text-xs font-bold text-gray-500 uppercase">No. Inventaris</th>
                    <th class="px-3 py-3 text-center text-xs font-bold text-gray-500 uppercase">Nama Aset</th>
                    <th class="px-3 py-3 text-center text-xs font-bold text-gray-500 uppercase">Jenis</th>
                    <th class="px-3 py-3 text-center text-xs font-bold text-gray-500 uppercase">Kondisi</th>
                    <th class="px-3 py-3 text-center text-xs font-bold text-gray-500 uppercase">Jumlah</th>
                    <th class="px-3 py-3 text-center text-xs font-bold text-gray-500 uppercase">Perolehan</th>
                    <th class="px-3 py-3 text-center text-xs font-bold text-gray-500 uppercase">Status</th>
                    <th class="px-3 py-3 text-center text-xs font-bold text-gray-500 uppercase">Aksi</th>
                </tr>
            </thead>

            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($asets as $aset)
                    <tr class="hover:bg-alabaster/60">
                        <td class="px-3 py-4 text-center font-mono text-gray-900 whitespace-nowrap">
                            {{ $aset->inventory_number }}
                        </td>

                        <td class="px-3 py-4 text-left font-medium text-gray-900">
                            {{ $aset->name }}
                        </td>

                        <td class="px-3 py-4 text-center text-gray-600 whitespace-nowrap">
                            {{ $aset->type->name ?? '-' }}
                        </td>

                        <td class="px-3 py-4 text-center text-gray-600 whitespace-nowrap">
                            {{ $aset->condition->name ?? '-' }}
                        </td>

                        <td class="px-3 py-4 text-center text-gray-900">
                            {{ $aset->quantity !== null ? number_format($aset->quantity, 0, ',', '.') : '-' }}
                        </td>

                        <td class="px-3 py-4 text-center text-gray-600 whitespace-nowrap">
                            {{ $aset->acquired_at->format('d/m/Y') }}
                        </td>

                        <td class="px-3 py-4 text-center whitespace-nowrap">
                            <x-aset-status-badge :status="$aset->status" />
                        </td>

                        <td class="px-3 py-4 text-center space-x-3 whitespace-nowrap">
                            <a href="{{ route('dokumen-aset.aset.show', $aset) }}"
                               class="text-sm font-medium text-pine hover:text-pine-deep hover:underline">
                                Lihat
                            </a>

                            @can('update', $aset)
                                <a href="{{ route('dokumen-aset.aset.edit', $aset) }}"
                                   class="text-sm font-medium text-pine hover:text-pine-deep hover:underline">
                                    Ubah
                                </a>
                            @endcan

                            @can('archive', $aset)
                                <form method="POST"
                                      action="{{ route('dokumen-aset.aset.archive', $aset) }}"
                                      class="inline"
                                      onsubmit="return confirm('Arsipkan aset ini? Data tetap tersimpan dan dapat dipulihkan.')">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit" class="text-sm font-medium text-ochre hover:underline">
                                        Arsipkan
                                    </button>
                                </form>
                            @endcan

                            @can('restore', $aset)
                                <form method="POST"
                                      action="{{ route('dokumen-aset.aset.restore', $aset) }}"
                                      class="inline"
                                      onsubmit="return confirm('Pulihkan aset ini menjadi Tercatat?')">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit" class="text-sm font-medium text-pine hover:text-pine-deep hover:underline">
                                        Pulihkan
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-3 py-8 text-center text-gray-500">
                            Belum ada aset yang cocok dengan pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $asets->links() }}</div>
