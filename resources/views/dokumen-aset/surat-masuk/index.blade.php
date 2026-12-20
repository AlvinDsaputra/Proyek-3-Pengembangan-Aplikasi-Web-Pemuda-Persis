<x-app-layout>
    <x-slot name="header">Surat Masuk</x-slot>

    <style>
        .incoming-list {
            container-type: inline-size;
        }

        .incoming-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .incoming-search {
            flex: 0 1 300px;
            min-width: 0;
            width: 100%;
        }

        .incoming-filter-select {
            flex: 0 1 155px;
            min-width: 130px;
        }

        .incoming-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 13px;
            line-height: 1.5;
            color: #374151;
        }

        .incoming-table th {
            padding: 12px;
            background: #f3f4f6;
            color: #4b5563;
            text-align: left;
            font-size: 13px;
            font-weight: 600;
            border-bottom: 1px solid #e5e7eb;
        }

        .incoming-table td {
            padding: 15px 12px;
            vertical-align: top;
            font-size: 13px;
            font-weight: 400;
            overflow-wrap: anywhere;
            border-bottom: 1px solid #e5e7eb;
        }

        .incoming-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .incoming-table tbody tr:hover {
            background: #faf9f5;
        }

        .incoming-letter-link {
            color: #0d3b2e;
            font-size: inherit;
            font-weight: 600;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .incoming-letter-link:hover {
            color: #0f6b50;
        }

        .incoming-letter-link:focus-visible {
            outline: 2px solid #0f6b50;
            outline-offset: 3px;
            border-radius: 3px;
        }

        .incoming-badge {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.4;
        }

        .incoming-mobile-label {
            display: none;
        }

        @@container (max-width: 850px) {
            .incoming-table,
            .incoming-table tbody {
                display: block;
                width: 100%;
            }

            .incoming-table colgroup,
            .incoming-table thead {
                display: none;
            }

            .incoming-table tbody tr {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px 16px;
                padding: 16px;
                border-bottom: 1px solid #e5e7eb;
            }

            .incoming-table tbody tr:last-child {
                border-bottom: 0;
            }

            .incoming-table td {
                display: block;
                min-width: 0;
                padding: 0;
                border: 0;
            }

            .incoming-mobile-label {
                display: block;
                margin-bottom: 3px;
                font-size: 12px;
                font-weight: 500;
                color: #6b7280;
            }

            .incoming-subject-cell,
            .incoming-empty-cell {
                grid-column: 1 / -1;
            }
        }

        @@media (max-width: 640px) {
            .incoming-search {
                flex: 1 1 100%;
            }

            .incoming-filter-select {
                flex: 1 1 130px;
            }
        }

        @@container (max-width: 420px) {
            .incoming-table tbody tr {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>

    <div class="py-4">
        <div class="mx-auto max-w-6xl">

            {{-- Judul dan tombol --}}
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold text-ink">
                    Daftar Surat Masuk
                </h2>

                <div class="flex flex-wrap gap-2">
                    @can('report', \Modules\DokumenAset\Models\IncomingLetter::class)
                        <a href="{{ route('dokumen-aset.surat-masuk.rekap.index') }}"
                           class="inline-flex min-h-[40px] items-center rounded-xl border border-stone-line bg-white px-4 py-2 text-sm font-medium text-ink hover:bg-stone-soft">
                            Rekap
                        </a>
                    @endcan

                    @can('create', \Modules\DokumenAset\Models\IncomingLetter::class)
                        <a href="{{ route('dokumen-aset.surat-masuk.create') }}"
                           class="inline-flex min-h-[40px] items-center rounded-xl bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-pine-deep">
                            + Catat Surat Masuk
                        </a>
                    @endcan
                </div>
            </div>

            {{-- Notifikasi --}}
            @if (session('success'))
                <div class="mb-4 rounded-xl bg-green-100 p-4 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Pencarian dan filter --}}
            <form method="GET"
                  action="{{ route('dokumen-aset.surat-masuk.index') }}"
                  class="incoming-filters mb-4">

                <input type="text"
                       id="q"
                       name="q"
                       value="{{ request('q') }}"
                       aria-label="Cari surat masuk"
                       placeholder="Cari surat..."
                       class="incoming-search min-h-[40px] rounded-xl border-stone-line bg-white px-3 text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                <select id="category"
                        name="category"
                        aria-label="Filter kategori"
                        class="incoming-filter-select min-h-[40px] rounded-xl border-stone-line bg-white px-3 text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                    <option value="">Semua Kategori</option>

                    @foreach ($categories as $category)
                        <option value="{{ $category }}"
                                @selected(request('category') === $category)>
                            {{ $category }}
                        </option>
                    @endforeach
                </select>

                <select id="status"
                        name="status"
                        aria-label="Filter status"
                        class="incoming-filter-select min-h-[40px] rounded-xl border-stone-line bg-white px-3 text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                    <option value="">Semua Status</option>

                    @foreach ($statuses as $status)
                        <option value="{{ $status }}"
                                @selected(request('status') === $status)>
                            {{ $status }}
                        </option>
                    @endforeach
                </select>

                <button type="submit"
                        class="min-h-[40px] rounded-xl bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-pine-deep">
                    Filter
                </button>

                @if (request('q') || request('category') || request('status'))
                    <a href="{{ route('dokumen-aset.surat-masuk.index') }}"
                       class="inline-flex min-h-[40px] items-center rounded-xl border border-stone-line bg-white px-4 text-sm text-ink hover:bg-stone-soft">
                        Reset
                    </a>
                @endif
            </form>

            {{-- Tabel surat masuk --}}
            <div class="incoming-list overflow-hidden rounded-xl border border-stone-line/80 bg-white shadow-sm">

                <table class="incoming-table">
                    <colgroup>
                        <col style="width: 18%">
                        <col style="width: 15%">
                        <col style="width: 20%">
                        <col style="width: 15%">
                        <col style="width: 12%">
                        <col style="width: 13%">
                    </colgroup>

                    <thead>
                        <tr>
                            <th scope="col">No. Surat</th>
                            <th scope="col">Tanggal Diterima</th>
                            <th scope="col">Perihal</th>
                            <th scope="col">Pengirim</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($letters as $letter)
                            @php
                                $statusColors = [
                                    'Tercatat' => 'bg-gray-100 text-gray-700',
                                    'Diarsipkan' => 'bg-blue-100 text-blue-800',
                                    'Ditindaklanjuti' => 'bg-green-100 text-green-800',
                                ];
                            @endphp

                            <tr>
                                {{-- Nomor surat --}}
                                <td>
                                    <span class="incoming-mobile-label">
                                        No. Surat
                                    </span>

                                    <a href="{{ route('dokumen-aset.surat-masuk.show', $letter) }}"
                                       class="incoming-letter-link"
                                       title="Lihat detail surat">
                                        {{ $letter->letter_number }}
                                    </a>
                                </td>

                                {{-- Tanggal diterima --}}
                                <td>
                                    <span class="incoming-mobile-label">
                                        Tanggal Diterima
                                    </span>

                                    {{ $letter->received_date?->format('d/m/Y') ?? '-' }}
                                </td>

                                {{-- Perihal --}}
                                <td class="incoming-subject-cell">
                                    <span class="incoming-mobile-label">
                                        Perihal
                                    </span>

                                    {{ $letter->subject }}
                                </td>

                                {{-- Pengirim --}}
                                <td>
                                    <span class="incoming-mobile-label">
                                        Pengirim
                                    </span>

                                    {{ $letter->sender }}
                                </td>

                                {{-- Kategori --}}
                                <td>
                                    <span class="incoming-mobile-label">
                                        Kategori
                                    </span>

                                    {{ $letter->category }}
                                </td>

                                {{-- Status --}}
                                <td>
                                    <span class="incoming-mobile-label">
                                        Status
                                    </span>

                                    <span class="incoming-badge {{ $statusColors[$letter->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $letter->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="incoming-empty-cell">
                                    <div class="py-8 text-center text-gray-500">
                                        Belum ada surat masuk yang sesuai.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($letters->hasPages())
                <div class="mt-4">
                    {{ $letters->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>