<x-app-layout>
    <x-slot name="header">Koreksi Kalender Hijriah</x-slot>

    <div class="py-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <h2 class="text-base font-semibold text-ink">{{ $month->monthName() }} {{ $month->hijri_year }} H</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Isi tanggal Masehi untuk 1 {{ $month->monthName() }} {{ $month->hijri_year }} H sesuai almanak Persis.
                    Menggeser tanggal ini juga mengubah jumlah hari bulan sebelumnya.
                </p>

                <form method="POST" action="{{ route('surat-keluar.master.hijri-months.update', $month) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    @include('surat-keluar.master.hijri-months._date-field', [
                        'value' => old('starts_on', $month->starts_on->toDateString()),
                        'min'   => $min,
                        'max'   => $max,
                    ])

                    <dl class="grid grid-cols-2 gap-3 rounded-xl bg-gray-50 p-3 text-xs text-gray-600">
                        <div>
                            <dt class="font-medium text-gray-500">Bulan sebelumnya</dt>
                            <dd>{{ $previous ? '1 '.$previous->monthName().' '.$previous->hijri_year.' H = '.\Modules\SuratKeluar\Services\LetterDate::masehiText($previous->starts_on) : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-gray-500">Bulan berikutnya</dt>
                            <dd>{{ $next ? '1 '.$next->monthName().' '.$next->hijri_year.' H = '.\Modules\SuratKeluar\Services\LetterDate::masehiText($next->starts_on) : '—' }}</dd>
                        </div>
                    </dl>

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('surat-keluar.master.hijri-months.index', ['year' => $month->hijri_year]) }}"
                           class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                            Batal
                        </a>
                        <button type="submit"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
