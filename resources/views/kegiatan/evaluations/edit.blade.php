<x-app-layout>
    <x-slot name="header">Form Evaluasi Kegiatan</x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
        <nav aria-label="Breadcrumb">
            <a href="{{ route('kegiatan.evaluations.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-pine hover:underline">
                &larr; Kembali ke Daftar Evaluasi Kegiatan
            </a>
        </nav>

        {{-- Ringkasan Informasi Kegiatan --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
                    {{ $activity->department?->name ?? 'Bidang Umum' }}
                </span>
                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                    Status Saat Ini: {{ $activity->statusLabel() }}
                </span>
            </div>

            <h2 class="mt-3 text-xl font-bold text-gray-900">{{ $activity->name }}</h2>

            <dl class="mt-4 grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Waktu Pelaksanaan</dt>
                    <dd class="mt-1 font-medium text-gray-900">
                        {{ $activity->start_datetime->locale('id')->translatedFormat('l, d F Y • H:i') }} WIB
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Lokasi</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $activity->location }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Rekap Peserta</dt>
                    <dd class="mt-1 font-medium text-gray-900">
                        {{ $activity->present_registrations_count }} Hadir / {{ $activity->active_registrations_count }} Terdaftar
                    </dd>
                </div>
            </dl>
        </div>

        {{-- Form Narasi Evaluasi --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <form method="POST" action="{{ route('kegiatan.evaluations.update', $activity) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <label for="highlights" class="block text-sm font-semibold text-gray-900">
                        Poin Penting Kegiatan (Highlights) <span class="text-red-600">*</span>
                    </label>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Ringkasan capaian utama, keputusan penting, atau hasil konkret dari pelaksanaan kegiatan.
                    </p>
                    <textarea
                        id="highlights"
                        name="highlights"
                        rows="4"
                        required
                        placeholder="Tuliskan poin-poin penting hasil kegiatan..."
                        class="mt-2 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                    >{{ old('highlights', $activity->evaluation?->highlights) }}</textarea>
                    @error('highlights')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="organization_evaluation" class="block text-sm font-semibold text-gray-900">
                        Evaluasi Penyelenggaraan <span class="text-red-600">*</span>
                    </label>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Catatan teknis kepanitiaan, ketepatan waktu, kesiapan tempat/sarana, serta kendala selama acara berlangsung.
                    </p>
                    <textarea
                        id="organization_evaluation"
                        name="organization_evaluation"
                        rows="4"
                        required
                        placeholder="Tuliskan evaluasi teknis penyelenggaraan acara..."
                        class="mt-2 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                    >{{ old('organization_evaluation', $activity->evaluation?->organization_evaluation) }}</textarea>
                    @error('organization_evaluation')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="participant_evaluation" class="block text-sm font-semibold text-gray-900">
                        Evaluasi Kepesertaan <span class="text-red-600">*</span>
                    </label>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Catatan tingkat kehadiran utusan Pimpinan Cabang (PC), partisipasi aktif, serta dinamika peserta selama kegiatan.
                    </p>
                    <textarea
                        id="participant_evaluation"
                        name="participant_evaluation"
                        rows="4"
                        required
                        placeholder="Tuliskan evaluasi partisipasi dan kehadiran peserta..."
                        class="mt-2 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                    >{{ old('participant_evaluation', $activity->evaluation?->participant_evaluation) }}</textarea>
                    @error('participant_evaluation')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 text-xs text-amber-900">
                    <strong>Catatan Otomatisasi:</strong> Dengan menyimpan evaluasi ini, status kegiatan akan otomatis ditetapkan menjadi <strong>Selesai</strong> dan narasi di atas langsung muncul pada dokumen <strong>Laporan RPT-02</strong>.
                </div>

                <div class="flex flex-col-reverse items-center justify-end gap-3 border-t border-gray-100 pt-5 sm:flex-row">
                    <a
                        href="{{ route('kegiatan.evaluations.index') }}"
                        class="inline-flex w-full items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:w-auto"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-pine px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-pine-deep sm:w-auto"
                    >
                        Simpan Evaluasi &amp; Tandai Selesai
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>