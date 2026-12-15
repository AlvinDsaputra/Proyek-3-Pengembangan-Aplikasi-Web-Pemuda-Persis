<x-app-layout>
    <x-slot name="header">Kelola Kegiatan</x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->has('activity'))
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                {{ $errors->first('activity') }}
            </div>
        @endif

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Daftar Kegiatan</h1>
                    <p class="mt-1 text-sm text-gray-600">Buat draf, perbarui informasi, publikasikan setelah keputusan rapat, atau batalkan kegiatan.</p>
                </div>
                <a
                    href="{{ route('kegiatan.management.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-pine px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-pine-deep"
                >
                    Buat Kegiatan
                </a>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                        <tr>
                            <th scope="col" class="px-4 py-3">Kegiatan</th>
                            <th scope="col" class="px-4 py-3">Jadwal</th>
                            <th scope="col" class="px-4 py-3">Pendaftar</th>
                            <th scope="col" class="px-4 py-3">Status</th>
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
                                    @if (in_array($activity->status, ['published', 'closed'], true) && ! $activity->beforeRegistrationDeadline())
                                        <div class="mt-1 text-xs font-medium text-amber-700">Pendaftaran sudah lewat</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if (! in_array($activity->status, ['completed', 'cancelled'], true))
                                            <a
                                                href="{{ route('kegiatan.management.edit', $activity) }}"
                                                class="inline-flex min-h-[36px] items-center rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                            >
                                                Ubah
                                            </a>
                                        @endif

                                        @if ($activity->status === 'draft')
                                            <form method="POST" action="{{ route('kegiatan.management.publish', $activity) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[36px] items-center rounded-lg bg-pine px-3 py-1.5 text-xs font-semibold text-white hover:bg-pine-deep">
                                                    Publikasikan
                                                </button>
                                            </form>
                                        @endif

                                        @if ($activity->status === 'published')
                                            <form
                                                method="POST"
                                                action="{{ route('kegiatan.management.close', $activity) }}"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menutup pendaftaran kegiatan ini? Peserta tidak dapat mendaftar lagi selama pendaftaran ditutup.')"
                                            >
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[36px] items-center rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                                                    Tutup Pendaftaran
                                                </button>
                                            </form>
                                        @elseif ($activity->status === 'closed')
                                            @if ($activity->beforeRegistrationDeadline())
                                                <form
                                                    method="POST"
                                                    action="{{ route('kegiatan.management.reopen', $activity) }}"
                                                    onsubmit="return confirm('Apakah Anda yakin ingin membuka kembali pendaftaran kegiatan ini?')"
                                                >
                                                    @csrf
                                                    <button type="submit" class="inline-flex min-h-[36px] items-center rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                                                        Buka Pendaftaran
                                                    </button>
                                                </form>
                                            @else
                                                <div class="inline-flex flex-col items-end gap-1">
                                                    <button
                                                        type="button"
                                                        disabled
                                                        title="Pendaftaran tidak dapat dibuka kembali karena sesi pertama sudah lewat. Ubah jadwal sesi terlebih dahulu jika kegiatan diundur."
                                                        class="inline-flex min-h-[36px] cursor-not-allowed items-center rounded-lg border border-gray-200 bg-gray-100 px-3 py-1.5 text-xs font-semibold text-gray-400"
                                                    >
                                                        Buka Pendaftaran
                                                    </button>
                                                    <span class="text-[11px] text-gray-500">Sesi pertama sudah lewat</span>
                                                </div>
                                            @endif
                                        @endif

                                        @if (! in_array($activity->status, ['completed', 'cancelled'], true))
                                            <a
                                                href="{{ route('kegiatan.management.cancel.form', $activity) }}"
                                                class="inline-flex min-h-[36px] items-center rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50"
                                            >
                                                Batalkan
                                            </a>
                                        @endif

                                        @if ($activity->status !== 'draft')
                                            <a
                                                href="{{ route('kegiatan.show', $activity->id) }}"
                                                class="inline-flex min-h-[36px] items-center rounded-lg px-3 py-1.5 text-xs font-semibold text-pine hover:bg-pine/5"
                                            >
                                                Lihat publik
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">
                                    Belum ada kegiatan. Buat draf pertama untuk memulai.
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
