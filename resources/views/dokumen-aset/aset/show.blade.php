<x-app-layout>
    <x-slot name="header">Detail Aset</x-slot>

    <div class="py-4">
        <div class="max-w-3xl mx-auto space-y-4">
            @if (session('success'))
                <div class="p-4 bg-green-100 text-green-800 text-sm rounded-xl">
                    {{ session('success') }}
                </div>
            @endif

            @if ($aset->isDihapus())
                <div class="p-4 bg-danger-bg text-danger text-sm rounded-xl">
                    Aset ini sudah dihapus dan tidak tampil di daftar aset. Datanya tetap tersimpan.
                </div>
            @endif

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-mono text-sm font-semibold text-ink-muted">{{ $aset->inventory_number }}</p>
                        <h2 class="mt-1 text-xl font-bold text-ink">{{ $aset->name }}</h2>
                    </div>
                    <x-aset-status-badge :status="$aset->status" />
                </div>

                <dl class="mt-6 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Jenis</dt>
                        <dd class="mt-1 text-ink">{{ $aset->type->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Kondisi</dt>
                        <dd class="mt-1 text-ink">{{ $aset->condition->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Jumlah</dt>
                        <dd class="mt-1 text-ink">
                            {{ $aset->quantity !== null ? number_format($aset->quantity, 0, ',', '.') : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Tanggal Perolehan</dt>
                        <dd class="mt-1 text-ink">{{ $aset->acquired_at->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Dicatat oleh</dt>
                        <dd class="mt-1 text-ink">{{ $aset->creator?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Terakhir diubah</dt>
                        <dd class="mt-1 text-ink">{{ $aset->updated_at->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Keterangan</dt>
                        <dd class="mt-1 whitespace-pre-line text-ink">{{ $aset->description ?: '-' }}</dd>
                    </div>
                </dl>

                <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-stone-line pt-4">
                    <a href="{{ route('dokumen-aset.aset.index') }}"
                       class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                        Kembali
                    </a>
                    @can('update', $aset)
                        <a href="{{ route('dokumen-aset.aset.edit', $aset) }}"
                           class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Ubah
                        </a>
                    @endcan
                    @can('delete', $aset)
                        <form method="POST" action="{{ route('dokumen-aset.aset.destroy', $aset) }}"
                              onsubmit="return confirm('Hapus aset ini? Hanya untuk kesalahan besar. Data tetap tersimpan dengan status Sudah Dihapus.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-4 py-2 bg-white border border-red-300 text-red-600 text-sm font-medium rounded-xl hover:bg-danger-bg transition-colors">
                                Hapus
                            </button>
                        </form>
                    @endcan
                </div>
            </div>

            {{-- Riwayat perubahan ditambahkan di step 8 --}}
        </div>
    </div>
</x-app-layout>
