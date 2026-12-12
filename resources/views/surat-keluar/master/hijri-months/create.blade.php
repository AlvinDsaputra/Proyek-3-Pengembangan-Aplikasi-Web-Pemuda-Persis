<x-app-layout>
    <x-slot name="header">Tambah Bulan Hijriah</x-slot>

    <div class="py-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <h2 class="text-base font-semibold text-ink">{{ \Modules\SuratKeluar\Models\HijriMonth::MONTH_NAMES[$month] }} {{ $year }} H</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Bulan ini menyambung bulan terakhir di tabel. Isi tanggal Masehi untuk 1 {{ \Modules\SuratKeluar\Models\HijriMonth::MONTH_NAMES[$month] }} {{ $year }} H sesuai almanak Persis.
                </p>

                <form method="POST" action="{{ route('surat-keluar.master.hijri-months.store') }}" class="mt-4 space-y-4">
                    @csrf

                    @include('surat-keluar.master.hijri-months._date-field', [
                        'value' => old('starts_on', $suggested),
                        'min'   => $suggested ? \Carbon\Carbon::parse($suggested)->subDay()->toDateString() : null,
                        'max'   => $suggested,
                    ])

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('surat-keluar.master.hijri-months.index') }}"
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
