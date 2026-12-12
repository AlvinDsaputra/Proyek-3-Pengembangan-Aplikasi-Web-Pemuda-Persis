<x-app-layout>
    <x-slot name="header">Evaluasi Kegiatan</x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div role="status" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                <span>{{ session('success') }}</span>
                <a href="{{ route('kegiatan.reports.show', 'rpt-02') }}" class="font-semibold underline hover:text-emerald-700">
                    Lihat di Rekap Kehadiran &amp; Evaluasi &rarr;
                </a>
            </div>
        @endif

        @if ($errors->has('evaluation'))
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                {{ $errors->first('evaluation') }}
            </div>
        @endif

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-100 pb-5">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Pencatatan Evaluasi Pascakegiatan</h2>
                    <p class="mt-1 text-sm text-gray-600">
                        Input catatan poin penting, evaluasi penyelenggaraan, dan evaluasi kepesertaan. Menyimpan evaluasi otomatis mengubah status kegiatan menjadi <strong>Selesai</strong> dan menampilkannya pada laporan Rekapitulasi Kehadiran dan Evaluasi Kegiatan.
                    </p>
                </div>
                <a
                    href="{{ route('kegiatan.reports.show', 'rpt-02') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50"
                >
                    Buka Rekap Kehadiran &amp; Evaluasi
                </a>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Kegiatan &amp; Bidang</th>
                            <th class="px-4 py-3">Waktu Pelaksanaan</th>
                            <th class="px-4 py-3">Peserta</th>
                            <th class="px-4 py-3">Status Kegiatan</th>
                            <th class="px-4 py-3">Status Evaluasi</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($activities as $activity)
                            <tr class="hover:bg-gray-50/70">
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-gray-900">{{ $activity->name }}</div>
                                    <div class="mt-0.5 text-xs text-gray-500">
                                        {{ $activity->department?->name ?? 'Bidang Umum' }} &bull; {{ $activity->location }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-gray-700">
                                    {{ $activity->start_datetime->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-gray-700">
                                    <span class="font-semibold text-gray-900">{{ $activity->present_registrations_count }}</span> hadir /
                                    <span>{{ $activity->active_registrations_count }}</span> terdaftar
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $activity->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $activity->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if ($activity->evaluation)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                            Sudah Diisi
                                        </span>
                                        <div class="mt-0.5 text-[11px] text-gray-500">
                                            oleh {{ $activity->evaluation->evaluator?->name ?? 'Pengurus' }}
                                        </div>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">
                                            Belum Dievaluasi
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                    <a
                                        href="{{ route('kegiatan.evaluations.edit', $activity) }}"
                                        class="inline-flex items-center rounded-xl px-3.5 py-2 text-xs font-semibold shadow-sm transition-colors {{ $activity->evaluation ? 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50' : 'bg-pine text-white hover:bg-pine-deep' }}"
                                    >
                                        {{ $activity->evaluation ? 'Perbarui Evaluasi' : 'Input Evaluasi' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    Belum ada kegiatan yang tersedia untuk dievaluasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($activities->hasPages())
                <div class="mt-4">
                    {{ $activities->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>