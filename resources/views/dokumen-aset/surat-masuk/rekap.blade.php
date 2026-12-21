<x-app-layout>
    <x-slot name="header">Rekap Surat Masuk</x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto">

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">

                {{-- Filter --}}
                <form method="GET"
                      action="{{ route('dokumen-aset.surat-masuk.rekap.index') }}"
                      class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    
                      <div>
                        <label for="period_id"
                            class="block text-xs font-medium text-ink">
                            Periode Kepengurusan
                        </label>

                        <select id="period_id"
                                name="period_id"
                                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                            <option value="">Semua periode</option>

                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}"
                                        @selected((string) ($filters['period_id'] ?? '') === (string) $period->id)>
                                    {{ $period->name }}{{ $period->is_active ? ' (Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>

                        @error('period_id')
                            <p class="mt-1 text-xs text-red-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="date_from"
                               class="block text-xs font-medium text-ink">
                            Tanggal Diterima Dari
                        </label>

                        <input type="date"
                               id="date_from"
                               name="date_from"
                               value="{{ $filters['date_from'] ?? '' }}"
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                        @error('date_from')
                            <p class="mt-1 text-xs text-red-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="date_to"
                               class="block text-xs font-medium text-ink">
                            Tanggal Diterima Sampai
                        </label>

                        <input type="date"
                               id="date_to"
                               name="date_to"
                               value="{{ $filters['date_to'] ?? '' }}"
                               class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                        @error('date_to')
                            <p class="mt-1 text-xs text-red-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="letter_type_id" class="block text-xs font-medium text-ink">
                            Jenis Surat
                        </label>
                        <select id="letter_type_id" name="letter_type_id"
                                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                            <option value="">Semua jenis surat</option>
                            @foreach ($letterTypes as $type)
                                <option value="{{ $type->id }}"
                                        @selected((string) ($filters['letter_type_id'] ?? '') === (string) $type->id)>
                                    {{ $type->code }} — {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status"
                               class="block text-xs font-medium text-ink">
                            Status
                        </label>

                        <select id="status"
                                name="status"
                                class="mt-1 w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">

                            <option value="">Semua status</option>

                            @foreach ($statuses as $status)
                                <option value="{{ $status }}"
                                        @selected(($filters['status'] ?? null) === $status)>
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-5">

                        <button type="submit"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Terapkan
                        </button>

                        <a href="{{ route('dokumen-aset.surat-masuk.rekap.index') }}"
                           class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft transition-colors">
                            Reset
                        </a>

                        <a href="{{ route('dokumen-aset.surat-masuk.rekap.excel', array_merge(
                            $filters,
                            ['year' => $filters['year'] ?? '']
                        )) }}"
                        class="inline-flex min-h-[40px] items-center rounded-xl bg-pine px-4 py-2 text-sm font-medium text-white hover:bg-pine-deep">
                            Ekspor Excel
                        </a>

                        <a href="{{ route('dokumen-aset.surat-masuk.index') }}"
                           class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft transition-colors">
                            Kembali
                        </a>
                    </div>
                </form>

                {{-- Total --}}
                <p class="mt-6 text-sm text-ink-muted">
                    Total:
                    <span class="font-semibold text-ink">
                        {{ $letters->count() }}
                    </span>
                    surat
                </p>

                {{-- Tabel rekap --}}
                <div class="mt-3 overflow-x-auto rounded-xl border border-stone-line/80">
                    <table class="min-w-full divide-y divide-stone-line text-sm">

                        <thead class="bg-stone-soft">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-pine uppercase">
                                    No.
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-pine uppercase">
                                    No. Surat
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-pine uppercase">
                                    Tanggal Diterima
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-pine uppercase">
                                    Jenis Surat
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-pine uppercase">
                                    Status
                                </th>
                            </tr>
                        </thead>

                        <tbody class="bg-white divide-y divide-stone-line/60">
                            @forelse ($letters as $letter)
                                <tr class="hover:bg-alabaster/60 transition-colors">

                                    <td class="px-6 py-4 text-ink">
                                        {{ $loop->iteration }}
                                    </td>

                                    <td class="px-6 py-4 text-ink">
                                        {{ $letter->letter_number }}
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap text-ink">
                                        {{ $letter->received_date?->format('d/m/Y') ?? '-' }}
                                    </td>

                                    <td class="px-6 py-4 text-ink">
                                        {{ $letter->letter_type_name }}
                                    </td>

                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @include(
                                            'dokumen-aset.surat-masuk.partials.status-badge',
                                            ['status' => $letter->status]
                                        )
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="px-6 py-10 text-center text-ink-muted">
                                        Tidak ada surat masuk yang sesuai filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>