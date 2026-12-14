<x-app-layout>
    <x-slot name="header">Batalkan Kegiatan</x-slot>

    <div class="mx-auto max-w-2xl space-y-6">
        <nav aria-label="Breadcrumb">
            <a href="{{ route('kegiatan.management.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-pine hover:underline">
                &larr; Kembali ke Daftar Kegiatan
            </a>
        </nav>

        <section class="space-y-5 rounded-2xl border border-red-200 bg-white p-6 shadow-sm sm:p-8">
            <div>
                <p class="text-sm font-semibold text-red-700">Konfirmasi pembatalan</p>
                <h1 class="mt-1 text-xl font-bold text-gray-900">{{ $activity->name }}</h1>
                <p class="mt-2 text-sm text-gray-600">Alasan pembatalan akan ditampilkan pada detail kegiatan dan diteruskan melalui trigger pemberitahuan peserta.</p>
            </div>

            <form
                method="POST"
                action="{{ route('kegiatan.management.cancel', $activity) }}"
                class="space-y-5"
                onsubmit="return confirm('Apakah Anda yakin ingin membatalkan kegiatan ini? Peserta akan menerima pemberitahuan pembatalan.')"
            >
                @csrf

                <div>
                    <label for="cancellation_reason" class="block text-sm font-semibold text-gray-900">Alasan pembatalan <span class="text-red-600">*</span></label>
                    <textarea
                        id="cancellation_reason"
                        name="cancellation_reason"
                        rows="4"
                        maxlength="5000"
                        required
                        class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-red-500 focus:ring-red-500"
                    >{{ old('cancellation_reason', $activity->cancellation_reason) }}</textarea>
                    @error('cancellation_reason')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-100 pt-5 sm:flex-row">
                    <a
                        href="{{ route('kegiatan.management.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Kembali
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-red-700 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-red-800"
                    >
                        Batalkan Kegiatan
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
