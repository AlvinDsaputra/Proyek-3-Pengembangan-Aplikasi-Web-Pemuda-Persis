<x-app-layout>
    <x-slot name="header">Detail Aset</x-slot>

    <div class="py-4">
        <div class="max-w-3xl mx-auto space-y-4">

            @if (session('success'))
                <div class="p-4 bg-green-100 text-green-800 text-sm rounded-xl">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('info'))
                <div class="p-4 bg-stone-soft text-ink text-sm rounded-xl">
                    {{ session('info') }}
                </div>
            @endif

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">

                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-mono text-sm font-semibold text-ink-muted">
                            {{ $aset->inventory_number }}
                        </p>

                        <h2 class="mt-1 text-xl font-bold text-ink">
                            {{ $aset->name }}
                        </h2>
                    </div>

                    <x-aset-status-badge :status="$aset->status" />
                </div>

                {{-- Gambar aset --}}
                @if ($aset->photo_path)
                    <img
                        src="{{ route('dokumen-aset.aset.foto', $aset) }}"
                        alt="Gambar aset {{ $aset->name }}"
                        class="mt-4 block mx-auto max-h-72 w-auto rounded-xl border border-stone-line object-contain"      
                    >
                @endif

                <dl class="mt-6 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Jenis
                        </dt>
                        <dd class="mt-1 text-ink">
                            {{ $aset->type->name ?? '-' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Kondisi
                        </dt>
                        <dd class="mt-1 text-ink">
                            {{ $aset->condition->name ?? '-' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Jumlah
                        </dt>
                        <dd class="mt-1 text-ink">
                            {{ $aset->quantity !== null ? number_format($aset->quantity, 0, ',', '.') : '-' }}
                        </dd>
                    </div>

                    {{-- Harga perolehan --}}
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Harga Perolehan
                        </dt>
                        <dd class="mt-1 text-ink">
                            {{ $aset->acquisition_price !== null ? 'Rp ' . number_format($aset->acquisition_price, 0, ',', '.') : '-' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Tanggal Perolehan
                        </dt>
                        <dd class="mt-1 text-ink">
                            {{ $aset->acquired_at?->format('d/m/Y') ?? '-' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Dicatat oleh
                        </dt>
                        <dd class="mt-1 text-ink">
                            {{ $aset->creator?->name ?? '-' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Terakhir diubah
                        </dt>
                        <dd class="mt-1 text-ink">
                            {{ $aset->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}
                        </dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Keterangan
                        </dt>
                        <dd class="mt-1 whitespace-pre-line text-ink">
                            {{ $aset->description ?: '-' }}
                        </dd>
                    </div>

                </dl>

                <div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-stone-line pt-4">

                    <a href="{{ route('dokumen-aset.aset.index') }}"
                       class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                        Kembali
                    </a>

                    @can('label', $aset)
                        <a href="{{ route('dokumen-aset.aset.label', $aset) }}"
                           class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                            Cetak Label
                        </a>
                    @endcan

                    @can('update', $aset)
                        <a href="{{ route('dokumen-aset.aset.edit', $aset) }}"
                           class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Ubah
                        </a>
                    @endcan

                    @can('archive', $aset)
                        <form method="POST"
                              action="{{ route('dokumen-aset.aset.archive', $aset) }}"
                              onsubmit="return confirm('Arsipkan aset ini? Data tetap tersimpan dan dapat dipulihkan.')">
                            @csrf
                            @method('PATCH')

                            <button type="submit"
                                    class="px-4 py-2 bg-white border border-stone-line text-ochre text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                                Arsipkan
                            </button>
                        </form>
                    @endcan

                    @can('restore', $aset)
                        <form method="POST"
                              action="{{ route('dokumen-aset.aset.restore', $aset) }}"
                              onsubmit="return confirm('Pulihkan aset ini menjadi Tercatat?')">
                            @csrf
                            @method('PATCH')

                            <button type="submit"
                                    class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                                Pulihkan
                            </button>
                        </form>
                    @endcan

                </div>
            </div>

            {{-- Riwayat Perubahan --}}
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">

                <h3 class="text-base font-bold text-ink">
                    Riwayat Perubahan
                </h3>

                <ol class="mt-4 space-y-4">
                    @forelse ($aset->histories as $riwayat)
                        <li class="border-l-2 border-stone-line pl-4 text-sm">

                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="font-semibold text-ink">
                                    {{ ucfirst($riwayat->action) }}
                                </span>

                                <span class="text-xs text-ink-muted">
                                    {{ $riwayat->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                </span>
                            </div>

                            @if ($riwayat->description)
                                <p class="mt-1 text-ink-muted">
                                    {{ $riwayat->description }}
                                </p>
                            @endif

                        </li>
                    @empty
                        <li class="text-sm text-ink-muted">
                            Belum ada riwayat perubahan.
                        </li>
                    @endforelse
                </ol>

            </div>

        </div>
    </div>
</x-app-layout>
