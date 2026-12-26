<x-app-layout>
    <x-slot name="header">Pemantauan Kegiatan</x-slot>

    <div class="space-y-6">
        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Pemantauan Kegiatan</h1>
                    <p class="mt-1 text-sm text-gray-600">
                        Lihat informasi seluruh kegiatan beserta jadwal, peserta, status, dan evaluasinya. Halaman ini hanya untuk melihat data.
                    </p>
                </div>
            </div>

            <form method="GET" action="{{ route('kegiatan.monitoring.index') }}" class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-6">
                    <label for="search" class="sr-only">Cari kegiatan</label>
                    <input
                        id="search"
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nama kegiatan, lokasi, atau pemateri..."
                        class="w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                    >
                </div>

                <div class="sm:col-span-4">
                    <label for="status" class="sr-only">Filter status kegiatan</label>
                    <select
                        id="status"
                        name="status"
                        class="w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                    >
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $option)
                            <option value="{{ $option }}" @selected($status === $option)>
                                {{ ucfirst($option) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2 sm:col-span-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-pine px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-pine-deep"
                    >
                        Filter
                    </button>
                    @if ($search !== '' || $status !== null)
                        <a
                            href="{{ route('kegiatan.monitoring.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                        <tr>
                            <th scope="col" class="px-4 py-3">Kegiatan</th>
                            <th scope="col" class="px-4 py-3">Jadwal &amp; Sesi</th>
                            <th scope="col" class="px-4 py-3">Peserta</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Evaluasi</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($activities as $activity)
                            @php($primarySession = $activity->sessions->first())
                            <tr class="align-top hover:bg-gray-50/70">
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-gray-900">{{ $activity->name }}</div>
                                    <div class="mt-0.5 text-xs text-gray-500">
                                        {{ $activity->department?->name ?? 'Bidang Umum' }} · {{ $activity->location }}
                                    </div>
                                    @if ($activity->status === 'cancelled' && $activity->cancellation_reason)
                                        <div class="mt-1 text-xs text-red-700">{{ $activity->cancellation_reason }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-gray-700">
                                    @if ($primarySession)
                                        {{ $primarySession->start_datetime->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                        <div class="mt-0.5 text-xs text-gray-500">
                                            {{ $primarySession->modeLabel() }}
                                            @if ($activity->sessions->count() > 1)
                                                · {{ $activity->sessions->count() }} sesi
                                            @else
                                                · 1 sesi
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs font-medium text-red-600">Belum ada sesi</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-gray-700">
                                    {{ $activity->active_registrations_count }} terdaftar
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700">
                                        {{ $activity->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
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
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a
                                            href="{{ route('kegiatan.reports.show', ['report' => 'rpt-02', 'activity_id' => $activity->id]) }}"
                                            class="inline-flex min-h-[36px] items-center rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                        >
                                            Lihat Rekap
                                        </a>
                                        @if ($activity->status !== 'draft')
                                            <a
                                                href="{{ route('kegiatan.show', $activity->id) }}"
                                                class="inline-flex min-h-[36px] items-center rounded-lg px-3 py-1.5 text-xs font-semibold text-pine hover:bg-pine/5"
                                            >
                                                Lihat Publik
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500">
                                    Tidak ada kegiatan yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($activities->hasPages())
                <div class="mt-4">{{ $activities->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
