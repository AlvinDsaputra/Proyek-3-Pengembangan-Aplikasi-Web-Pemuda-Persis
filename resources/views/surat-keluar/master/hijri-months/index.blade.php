<x-app-layout>
    <x-slot name="header">Master Surat</x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto">
            @include('surat-keluar.master._tabs')

            <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                <h2 class="text-lg font-semibold text-ink">Kalender Hijriah</h2>
                @can('create', \Modules\SuratKeluar\Models\HijriMonth::class)
                    <a href="{{ route('surat-keluar.master.hijri-months.create') }}"
                       class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                        + Tambah Bulan Berikutnya
                    </a>
                @endcan
            </div>
            <p class="mb-4 text-sm text-ink-muted">
                Tanggal Hijriah pada surat (titimangsa dan hari kegiatan) dihitung dari tanggal 1 setiap bulan di tabel ini.
                Data awal mengikuti kalender Umm al-Qura. Bila almanak Persis menetapkan awal bulan berbeda, koreksi lewat tombol Edit.
            </p>

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 text-sm rounded-xl">{{ session('success') }}</div>
            @endif

            <div class="mb-4 grid gap-3 md:grid-cols-2">
                <div class="rounded-xl border border-stone-line/80 bg-white p-4">
                    <p class="text-xs font-medium uppercase text-gray-500">Hari ini</p>
                    <p class="mt-1 text-sm font-semibold text-ink">{{ $todayText }}</p>
                    @if ($todayHijri['estimated'])
                        <p class="mt-1 text-xs text-amber-700">Masih perkiraan: bulan ini belum ada di tabel.</p>
                    @endif
                </div>
                <div class="rounded-xl border border-stone-line/80 bg-white p-4">
                    <p class="text-xs font-medium uppercase text-gray-500">Jangkauan tabel</p>
                    @if ($first && $last)
                        <p class="mt-1 text-sm font-semibold text-ink">
                            1 {{ $first->monthName() }} {{ $first->hijri_year }} H – akhir {{ \Modules\SuratKeluar\Models\HijriMonth::MONTH_NAMES[$last->hijri_month === 1 ? 12 : $last->hijri_month - 1] }} {{ $last->hijri_month === 1 ? $last->hijri_year - 1 : $last->hijri_year }} H
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            {{ \Modules\SuratKeluar\Services\LetterDate::masehiText($first->starts_on) }} s.d. {{ \Modules\SuratKeluar\Services\LetterDate::masehiText($last->starts_on->copy()->subDay()) }}.
                            Di luar rentang ini tanggal Hijriah dihitung dengan rumus perkiraan.
                        </p>
                    @else
                        <p class="mt-1 text-sm text-amber-700">Tabel masih kosong. Jalankan <code class="font-mono">php artisan db:seed --class=HijriMonthSeeder</code>.</p>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('surat-keluar.master.hijri-months.index') }}" class="mb-4 flex flex-wrap gap-2">
                <select name="year" onchange="this.form.submit()"
                        class="rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                    @foreach ($years as $option)
                        <option value="{{ $option }}" @selected($option === $year)>{{ $option }} H</option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit" class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl">Tampilkan</button>
                </noscript>
            </form>

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bulan Hijriah</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal 1 (Masehi)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Berakhir</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah Hari</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($months as $month)
                                @php
                                    $isCurrent = $today->gte($month->starts_on) && $month->ends_on && $today->lte($month->ends_on);
                                @endphp
                                <tr @class(['hover:bg-alabaster/60', 'bg-pine/5' => $isCurrent])>
                                    <td class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">
                                        {{ $month->hijri_month }}. {{ $month->monthName() }} {{ $month->hijri_year }} H
                                        @if ($isCurrent)
                                            <span class="ml-2 px-2 py-0.5 text-xs font-semibold rounded-full bg-pine/10 text-pine">Bulan ini</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-gray-700 whitespace-nowrap">
                                        {{ \Modules\SuratKeluar\Services\LetterDate::dayName($month->starts_on) }}, {{ \Modules\SuratKeluar\Services\LetterDate::masehiText($month->starts_on) }}
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 whitespace-nowrap">
                                        {{ $month->ends_on ? \Modules\SuratKeluar\Services\LetterDate::masehiText($month->ends_on) : '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 whitespace-nowrap">
                                        @if ($month->days)
                                            {{ $month->days }} hari
                                        @else
                                            <span class="text-xs text-gray-400">menunggu bulan berikutnya</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        @can('update', $month)
                                            <a href="{{ route('surat-keluar.master.hijri-months.edit', $month) }}"
                                               class="text-sm font-medium text-pine hover:text-pine-deep hover:underline">Edit</a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-gray-500">Belum ada data untuk tahun ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
