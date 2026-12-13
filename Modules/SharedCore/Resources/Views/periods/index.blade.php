<x-app-layout>
    <x-slot name="header">Periode Kepengurusan</x-slot>

    <div
        class="mx-auto max-w-5xl space-y-6 pb-8"
        x-data="{
            activatingId: null,
            activatingName: '',
            openHandover(id, name) {
                this.activatingId = id;
                this.activatingName = name;
            },
            closeHandover() {
                this.activatingId = null;
                this.activatingName = '';
            }
        }"
        @keydown.escape.window="closeHandover()"
    >
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-ink">Daftar Periode Kepengurusan</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Aktivasi periode baru akan mereset nomor urut surat ke 001 dan dapat sekaligus mengganti akun Ketua PD.
                </p>
            </div>

            <a
                href="{{ route('admin.periods.create') }}"
                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-[transform,background-color] duration-150 ease-spring hover:-translate-y-0.5 hover:bg-brand-hover active:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Periode</span>
            </a>
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-brand/25 bg-brand-soft px-4 py-3 text-sm font-medium text-brand-ink">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section aria-label="Ketua PD aktif saat ini" class="surface-card flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Ketua PD Aktif</p>
                @if ($currentKetuas->isNotEmpty())
                    <p class="mt-1 text-sm font-semibold text-ink">
                        {{ $currentKetuas->map(fn ($k) => $k->name . ($k->npa ? ' (NPA ' . $k->npa . ')' : ''))->implode(', ') }}
                    </p>
                @else
                    <p class="mt-1 text-sm font-medium text-ochre">Belum ada akun Ketua PD yang aktif.</p>
                @endif
            </div>

            <a
                href="{{ route('admin.users.index', ['role' => 'ketua']) }}"
                class="inline-flex min-h-[44px] items-center rounded-xl border border-stone-line bg-white px-3.5 text-xs font-semibold text-ink transition-colors hover:border-brand/40 hover:text-brand-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
            >
                Kelola Akun Ketua PD
            </a>
        </section>

        <section aria-label="Tabel periode kepengurusan" class="surface-card overflow-hidden">
            @if ($periods->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-line text-sm">
                        <thead class="bg-alabaster/80 text-left text-xs font-semibold text-ink-muted">
                            <tr>
                                <th class="px-6 py-3">Nama Periode</th>
                                <th class="px-6 py-3">Masa Bakti</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-line bg-white">
                            @foreach ($periods as $period)
                                <tr class="transition-colors duration-150 hover:bg-alabaster/60">
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-ink">{{ $period->name }}</p>
                                        @if ($period->activatedBy)
                                            <p class="mt-0.5 text-xs text-ink-muted">
                                                Diaktifkan oleh {{ $period->activatedBy->name }}
                                                @if ($period->activated_at)
                                                    pada {{ $period->activated_at->format('d/m/Y H:i') }}
                                                @endif
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 tabular-nums text-ink-muted">
                                        {{ $period->start_date->format('d/m/Y') }} s.d. {{ $period->end_date->format('d/m/Y') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($period->is_active)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand-ink">
                                                <span class="h-1.5 w-1.5 rounded-full bg-brand" aria-hidden="true"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-stone-soft px-2.5 py-0.5 text-xs font-medium text-ink-muted">
                                                Arsip
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @unless ($period->is_active)
                                            <button
                                                type="button"
                                                @click="openHandover({{ $period->id }}, @js($period->name))"
                                                class="inline-flex min-h-[44px] items-center rounded-xl border border-brand/30 bg-brand-soft px-3.5 text-xs font-semibold text-brand-ink transition-colors hover:bg-brand/15 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                                            >
                                                Aktifkan &amp; Serah Terima
                                            </button>
                                        @else
                                            <span class="text-xs font-medium text-ink-muted">Sedang berjalan</span>
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-semibold text-ink">Belum ada periode kepengurusan.</p>
                    <p class="mt-1 text-xs text-ink-muted">Tambahkan periode pertama untuk memulai operasional surat keluar.</p>
                    <div class="mt-4">
                        <a
                            href="{{ route('admin.periods.create') }}"
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-4 text-xs font-semibold text-white hover:bg-brand-hover"
                        >
                            Tambah Periode
                        </a>
                    </div>
                </div>
            @endif
        </section>

        <div
            x-show="activatingId !== null"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="handover-modal-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-pine-deep/45 p-4"
            @click.self="closeHandover()"
        >
            <div class="surface-card w-full max-w-lg overflow-hidden shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-stone-line px-6 py-4">
                    <div>
                        <h3 id="handover-modal-title" class="text-base font-bold text-ink">
                            Aktivasi Periode &amp; Pergantian Ketua PD
                        </h3>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            Periode terpilih: <span class="font-semibold text-ink" x-text="activatingName"></span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeHandover()"
                        aria-label="Tutup dialog aktivasi periode"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-ink-muted hover:bg-alabaster hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @foreach ($periods as $period)
                    @unless ($period->is_active)
                        <form
                            x-show="activatingId === {{ $period->id }}"
                            method="POST"
                            action="{{ route('admin.periods.activate', $period) }}"
                            class="space-y-4 p-6"
                        >
                            @csrf
                            @method('PATCH')

                            <div class="rounded-xl border border-ochre-border/40 bg-ochre-bg px-4 py-3 text-xs leading-relaxed text-ochre">
                                Nomor urut surat keluar pada periode baru akan otomatis dimulai kembali dari <strong>001</strong>.
                            </div>

                            <div>
                                <label for="new_ketua_id_{{ $period->id }}" class="block text-sm font-semibold text-ink">
                                    Akun Ketua PD untuk Periode Baru (Opsional)
                                </label>
                                <select
                                    id="new_ketua_id_{{ $period->id }}"
                                    name="new_ketua_id"
                                    class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                                >
                                    <option value="">Biarkan akun Ketua PD saat ini</option>
                                    @foreach ($ketuaCandidates as $candidate)
                                        <option value="{{ $candidate->id }}">
                                            {{ $candidate->name }} ({{ $candidate->email }}){{ $candidate->is_active ? '' : ' [Nonaktif - akan diaktifkan]' }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-ink-muted">
                                    Jika akun Ketua PD baru belum ada, buat terlebih dahulu di menu Pengguna.
                                </p>
                            </div>

                            <div>
                                <input type="hidden" name="deactivate_previous_ketua" value="0">
                                <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        name="deactivate_previous_ketua"
                                        value="1"
                                        checked
                                        class="h-4 w-4 rounded border-stone-line text-brand focus:ring-brand"
                                    >
                                    <span>Nonaktifkan akun Ketua PD periode sebelumnya (tidak bisa login)</span>
                                </label>
                            </div>

                            <div class="flex items-center justify-end gap-3 border-t border-stone-line pt-4">
                                <button
                                    type="button"
                                    @click="closeHandover()"
                                    class="inline-flex min-h-[44px] items-center rounded-xl border border-stone-line bg-white px-4 text-sm font-semibold text-ink-muted hover:bg-alabaster hover:text-ink"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-5 text-sm font-semibold text-white hover:bg-brand-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                                >
                                    Konfirmasi &amp; Aktifkan
                                </button>
                            </div>
                        </form>
                    @endunless
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
