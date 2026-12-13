<x-app-layout>
    <x-slot name="header">Tambah Periode Kepengurusan</x-slot>

    <div class="mx-auto max-w-2xl space-y-6 pb-8">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-ink">Periode Kepengurusan Baru</h2>
                <p class="mt-1 text-sm text-ink-muted">Periode baru disimpan sebagai arsip terlebih dahulu hingga diaktifkan.</p>
            </div>

            <a
                href="{{ route('admin.periods.index') }}"
                class="inline-flex min-h-[44px] items-center rounded-xl border border-stone-line bg-white px-4 text-sm font-semibold text-ink hover:bg-alabaster focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
            >
                Kembali
            </a>
        </div>

        <section class="surface-card p-6">
            <form method="POST" action="{{ route('admin.periods.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-semibold text-ink">
                        Nama Periode <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        required
                        value="{{ old('name') }}"
                        placeholder="Contoh: Periode Kepengurusan 2027-2029"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                    @error('name')
                        <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="start_date" class="block text-sm font-semibold text-ink">
                            Tanggal Mulai <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="start_date"
                            name="start_date"
                            type="date"
                            required
                            value="{{ old('start_date') }}"
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                        >
                        @error('start_date')
                            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="end_date" class="block text-sm font-semibold text-ink">
                            Tanggal Selesai <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="end_date"
                            name="end_date"
                            type="date"
                            required
                            value="{{ old('end_date') }}"
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                        >
                        @error('end_date')
                            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-stone-line pt-5">
                    <a
                        href="{{ route('admin.periods.index') }}"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-stone-line bg-white px-4 text-sm font-semibold text-ink-muted hover:bg-alabaster hover:text-ink"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-5 text-sm font-semibold text-white hover:bg-brand-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                    >
                        Simpan Periode
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
