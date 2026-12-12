<x-app-layout>
    <x-slot name="header">Tambah Pengguna</x-slot>

    <div class="mx-auto max-w-3xl space-y-6 pb-8">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-ink">Buat Akun Pengguna Baru</h2>
                <p class="mt-1 text-sm text-ink-muted">Lengkapi identitas, nomor NPA, dan peran akses pengguna.</p>
            </div>

            <a
                href="{{ route('admin.users.index') }}"
                class="inline-flex min-h-[44px] items-center rounded-xl border border-stone-line bg-white px-4 text-sm font-semibold text-ink transition-colors hover:bg-alabaster focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
            >
                Kembali
            </a>
        </div>

        <section class="surface-card p-6">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6">
                @csrf

                @include('shared-core::users._form')

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-stone-line pt-5">
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="inline-flex min-h-[44px] items-center rounded-xl border border-stone-line bg-white px-4 text-sm font-semibold text-ink-muted hover:bg-alabaster hover:text-ink"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-5 text-sm font-semibold text-white transition-[transform,background-color] duration-150 ease-spring hover:-translate-y-0.5 hover:bg-brand-hover active:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                    >
                        Simpan Pengguna
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
