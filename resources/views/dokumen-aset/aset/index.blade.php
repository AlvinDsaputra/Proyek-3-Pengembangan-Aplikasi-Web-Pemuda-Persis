<x-app-layout>
    <x-slot name="header">Aset Organisasi</x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="text-lg font-semibold text-ink">Daftar Aset</h2>

                <div class="flex flex-wrap items-center gap-2">
                    <a id="aset-rekap-link"
                       href="{{ route('dokumen-aset.aset.rekap', request()->query()) }}"
                       data-base="{{ route('dokumen-aset.aset.rekap') }}"
                       class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                        Rekap Excel
                    </a>

                    @can('create', \Modules\DokumenAset\Models\Aset::class)
                        <a href="{{ route('dokumen-aset.aset.create') }}"
                           class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            + Catat Aset
                        </a>
                    @endcan
                </div>
            </div>

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 text-sm rounded-xl">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Boleh turun baris di layar sempit, jadi tombol Reset tidak pernah terpotong --}}
            <form id="aset-filter-form"
                  method="GET"
                  action="{{ route('dokumen-aset.aset.index') }}"
                  class="mb-2 flex flex-wrap items-center gap-2">

                <label for="filter-search" class="sr-only">Cari aset</label>
                <input
                    type="text"
                    id="filter-search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari aset ..."
                    class="min-w-[10rem] flex-1 rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine"
                >

                <label for="filter-type" class="sr-only">Filter jenis aset</label>
                <select
                    id="filter-type"
                    name="asset_type_id"
                    class="shrink-0 rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine"
                >
                    <option value="">Jenis</option>

                    @foreach ($types as $type)
                        <option value="{{ $type->id }}"
                            @selected(request('asset_type_id') == $type->id)>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>

                <label for="filter-condition" class="sr-only">Filter kondisi aset</label>
                <select
                    id="filter-condition"
                    name="asset_condition_id"
                    class="shrink-0 rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine"
                >
                    <option value="">Kondisi</option>

                    @foreach ($conditions as $condition)
                        <option value="{{ $condition->id }}"
                            @selected(request('asset_condition_id') == $condition->id)>
                            {{ $condition->name }}
                        </option>
                    @endforeach
                </select>

                <label for="filter-status" class="sr-only">Filter status aset</label>
                <select
                    id="filter-status"
                    name="status"
                    class="shrink-0 rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine"
                >
                    <option value="Tercatat" @selected(request('status') !== 'Diarsipkan')>Tercatat</option>
                    <option value="Diarsipkan" @selected(request('status') === 'Diarsipkan')>Diarsipkan</option>
                </select>

                <div class="flex shrink-0 items-center gap-1">
                    <label for="filter-dari" class="text-xs font-medium text-ink-muted">Perolehan</label>
                    <input
                        type="date"
                        id="filter-dari"
                        name="tanggal_dari"
                        value="{{ request('tanggal_dari') }}"
                        class="w-36 rounded-xl border-stone-line bg-white px-2 text-sm text-ink shadow-sm focus:border-pine focus:ring-pine"
                    >
                    <span class="text-xs text-ink-muted" aria-hidden="true">s/d</span>
                    <label for="filter-sampai" class="sr-only">Perolehan sampai</label>
                    <input
                        type="date"
                        id="filter-sampai"
                        name="tanggal_sampai"
                        value="{{ request('tanggal_sampai') }}"
                        class="w-36 rounded-xl border-stone-line bg-white px-2 text-sm text-ink shadow-sm focus:border-pine focus:ring-pine"
                    >
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="submit"
                        class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors"
                    >
                        Filter
                    </button>

                    <a
                        id="aset-filter-reset"
                        href="{{ route('dokumen-aset.aset.index') }}"
                        class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors"
                    >
                        Reset
                    </a>
                </div>
            </form>

            @error('tanggal_dari') <p class="mb-2 text-xs text-red-600">{{ $message }}</p> @enderror
            @error('tanggal_sampai') <p class="mb-2 text-xs text-red-600">{{ $message }}</p> @enderror
            <div class="mb-2"></div>

            <div id="aset-table-wrapper" aria-live="polite">
                @include('dokumen-aset.aset._table')
            </div>
        </div>
    </div>

    <script src="{{ asset('js/aset.js') }}" defer></script>
</x-app-layout>
