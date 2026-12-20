<x-app-layout>
    <x-slot name="header">Surat Masuk</x-slot>

    <style>
        .incoming-list {
            container-type: inline-size;
        }

        .incoming-tabs,
        .incoming-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .incoming-search {
            flex: 0 1 230px;
            min-width: 0;
            width: 100%;
        }

        .incoming-filter {
            flex: 0 1 155px;
            min-width: 125px;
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
            padding: 12px 10px;
            background: #f3f4f6;
            color: #4b5563;
            text-align: left;
            font-size: 13px;
            font-weight: 600;
            border-bottom: 1px solid #e5e7eb;
        }

        .incoming-table td {
            padding: 14px 10px;
            vertical-align: middle;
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
            font-weight: 600;
            text-decoration: underline;
            text-underline-offset: 3px;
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

            .incoming-filter {
                flex: 1 1 125px;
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

            @if (session('success'))
                <div class="mb-4 rounded-xl bg-green-100 p-4 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            <div class="incoming-tabs mb-4">
                <a href="{{ route('dokumen-aset.surat-masuk.index', ['tab' => 'aktif']) }}"
                   class="rounded-full px-4 py-1.5 text-sm font-medium
                   {{ $tab === 'aktif'
                       ? 'bg-pine text-white'
                       : 'border border-stone-line bg-white text-ink hover:bg-stone-soft' }}">
                    Aktif
                </a>

                <a href="{{ route('dokumen-aset.surat-masuk.index', ['tab' => 'arsip']) }}"
                   class="rounded-full px-4 py-1.5 text-sm font-medium
                   {{ $tab === 'arsip'
                       ? 'bg-pine text-white'
                       : 'border border-stone-line bg-white text-ink hover:bg-stone-soft' }}">
                    Arsip
                </a>
            </div>

            <form method="GET"
                  action="{{ route('dokumen-aset.surat-masuk.index') }}"
                  class="incoming-filters mb-4">

                <input type="hidden" name="tab" value="{{ $tab }}">

                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       aria-label="Cari surat masuk"
                       placeholder="Cari surat..."
                       class="incoming-search min-h-[40px] rounded-xl border-stone-line bg-white px-3 text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                <select name="category"
                        aria-label="Jenis surat"
                        class="incoming-filter min-h-[40px] rounded-xl border-stone-line bg-white px-3 text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                    <option value="">Semua Jenis</option>

                    @foreach ($categories as $category)
                        <option value="{{ $category }}"
                                @selected(request('category') === $category)>
                            {{ $category }}
                        </option>
                    @endforeach
                </select>

                @if ($tab === 'aktif')
                    <select name="status"
                            aria-label="Status surat"
                            class="incoming-filter min-h-[40px] rounded-xl border-stone-line bg-white px-3 text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                        <option value="">Semua Status</option>

                        <option value="Tercatat"
                                @selected(request('status') === 'Tercatat')>
                            Tercatat
                        </option>

                        <option value="Ditindaklanjuti"
                                @selected(request('status') === 'Ditindaklanjuti')>
                            Ditindaklanjuti
                        </option>
                    </select>
                @endif

                <button type="submit"
                        class="min-h-[40px] rounded-xl bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-pine-deep">
                    Cari
                </button>

                @if (request('q') || request('category') || request('status'))
                    <a href="{{ route('dokumen-aset.surat-masuk.index', ['tab' => $tab]) }}"
                       class="inline-flex min-h-[40px] items-center rounded-xl border border-stone-line bg-white px-4 text-sm text-ink hover:bg-stone-soft">
                        Reset
                    </a>
                @endif
            </form>

            <div class="incoming-list overflow-hidden rounded-xl border border-stone-line/80 bg-white shadow-sm">

                <table class="incoming-table">
                    <colgroup>
                        <col style="width: 18%">
                        <col style="width: 12%">
                        <col style="width: 18%">
                        <col style="width: 15%">
                        <col style="width: 13%">
                        <col style="width: 13%">
                        <col style="width: 9%">
                    </colgroup>

                    <thead>
                        <tr>
                            <th scope="col">No. Surat</th>
                            <th scope="col">Tanggal Diterima</th>
                            <th scope="col">Perihal</th>
                            <th scope="col">Pengirim</th>
                            <th scope="col">Jenis Surat</th>
                            <th scope="col">Status</th>
                            <th scope="col">Akses</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($letters as $letter)
                            @php
                                $statusColors = [
                                    'Tercatat' => 'bg-gray-100 text-gray-700',
                                    'Ditindaklanjuti' => 'bg-green-100 text-green-800',
                                    'Diarsipkan' => 'bg-blue-100 text-blue-800',
                                ];
                            @endphp

                            <tr>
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

                                <td>
                                    <span class="incoming-mobile-label">
                                        Tanggal Diterima
                                    </span>

                                    {{ $letter->received_date?->format('d/m/Y') ?? '-' }}
                                </td>

                                <td class="incoming-subject-cell">
                                    <span class="incoming-mobile-label">
                                        Perihal
                                    </span>

                                    {{ $letter->subject }}
                                </td>

                                <td>
                                    <span class="incoming-mobile-label">
                                        Pengirim
                                    </span>

                                    {{ $letter->sender }}
                                </td>

                                <td>
                                    <span class="incoming-mobile-label">
                                        Jenis Surat
                                    </span>

                                    {{ $letter->category }}
                                </td>

                                <td>
                                    <span class="incoming-mobile-label">
                                        Status
                                    </span>

                                    <span class="incoming-badge {{ $statusColors[$letter->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $letter->status }}
                                    </span>
                                </td>

                                <td>
                                    <span class="incoming-mobile-label">Akses</span>

                                    <span class="incoming-badge {{ $letter->is_public
                                        ? 'bg-green-100 text-green-800'
                                        : 'bg-amber-50 text-amber-700' }}">
                                        {{ $letter->is_public ? 'Publik' : 'Privat' }}
                                    </span>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="7" class="incoming-empty-cell">
                                    <div class="py-8 text-center text-gray-500">
                                        {{ $tab === 'arsip'
                                            ? 'Belum ada surat yang diarsipkan sesuai filter.'
                                            : 'Belum ada surat aktif yang sesuai.' }}
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($letters->hasPages())
                <div class="mt-4">
                    {{ $letters->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>