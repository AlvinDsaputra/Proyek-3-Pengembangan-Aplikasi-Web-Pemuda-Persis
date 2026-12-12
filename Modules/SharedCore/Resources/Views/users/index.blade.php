<x-app-layout>
    <x-slot name="header">Kelola Akun Pengguna</x-slot>

    <div class="mx-auto max-w-6xl space-y-6 pb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-ink">Daftar Akun Pengguna</h2>
                <p class="mt-1 text-sm text-ink-muted">
                    Kelola akun pengurus, nomor NPA, peran akses, serta status aktif pengguna.
                </p>
            </div>

            <a
                href="{{ route('admin.users.create') }}"
                class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-[transform,background-color] duration-150 ease-spring hover:-translate-y-0.5 hover:bg-brand-hover active:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Pengguna</span>
            </a>
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-brand/25 bg-brand-soft px-4 py-3 text-sm font-medium text-brand-ink">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">Tindakan belum dapat diproses:</p>
                <ul class="mt-1 list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section aria-label="Filter daftar pengguna" class="surface-card p-5">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 gap-4 md:grid-cols-12 md:items-end">
                <div class="md:col-span-5">
                    <label for="search" class="block text-xs font-semibold text-ink-muted">Cari nama, email, atau NPA</label>
                    <input
                        id="search"
                        name="search"
                        type="text"
                        value="{{ request('search') }}"
                        placeholder="Ketik nama, email, atau nomor NPA"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink placeholder:text-ink-muted/70 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                </div>

                <div class="md:col-span-3">
                    <label for="role" class="block text-xs font-semibold text-ink-muted">Peran</label>
                    <select
                        id="role"
                        name="role"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua peran</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="status" class="block text-xs font-semibold text-ink-muted">Status</label>
                    <select
                        id="status"
                        name="status"
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Semua status</option>
                        <option value="active" @selected(request('status') === 'active')>Aktif</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 md:col-span-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-xl bg-pine px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2"
                    >
                        Terapkan
                    </button>

                    @if (request()->hasAny(['search', 'role', 'status']))
                        <a
                            href="{{ route('admin.users.index') }}"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-stone-line bg-white px-3 text-xs font-semibold text-ink-muted transition-colors hover:bg-alabaster hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        <section aria-label="Tabel akun pengguna" class="surface-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-line px-6 py-3.5">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    Total ditemukan: <span class="tabular-nums text-ink">{{ $users->total() }}</span> akun
                </p>
                <p class="text-xs text-ink-muted">
                    Admin aktif saat ini: <span class="font-semibold tabular-nums text-ink">{{ $activeAdminCount }}</span>
                </p>
            </div>

            @if ($users->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-line text-sm">
                        <thead class="bg-alabaster/80 text-left text-xs font-semibold text-ink-muted">
                            <tr>
                                <th class="px-6 py-3">Pengguna</th>
                                <th class="px-6 py-3">NPA &amp; Asal PC</th>
                                <th class="px-6 py-3">Peran</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-line bg-white">
                            @foreach ($users as $item)
                                <tr class="transition-colors duration-150 hover:bg-alabaster/60">
                                    <td class="px-6 py-4">
                                        <p class="font-semibold text-ink">
                                            {{ $item->name }}
                                            @if ($item->id === Auth::id())
                                                <span class="ml-1.5 rounded-md bg-stone-soft px-1.5 py-0.5 text-[11px] font-medium text-ink-muted">Anda</span>
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink-muted">{{ $item->email }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="font-medium tabular-nums text-ink">{{ $item->npa ?: '-' }}</p>
                                        <p class="mt-0.5 text-xs text-ink-muted">
                                            {{ $item->provincialBranch?->name ?? 'Tidak terikat cabang' }}
                                        </p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-1.5">
                                            @forelse ($item->roles as $role)
                                                <span class="inline-flex rounded-full border border-stone-line bg-alabaster px-2.5 py-0.5 text-xs font-medium text-ink">
                                                    {{ $role->name }}
                                                </span>
                                            @empty
                                                <span class="text-xs text-ink-muted">Belum ditetapkan</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($item->is_active)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand-ink">
                                                <span class="h-1.5 w-1.5 rounded-full bg-brand" aria-hidden="true"></span>
                                                Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-stone-soft px-2.5 py-0.5 text-xs font-semibold text-ink-muted">
                                                <span class="h-1.5 w-1.5 rounded-full bg-ink-muted/60" aria-hidden="true"></span>
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <a
                                                href="{{ route('admin.users.edit', $item) }}"
                                                class="inline-flex min-h-[44px] items-center rounded-lg border border-stone-line bg-white px-3 text-xs font-semibold text-ink transition-colors hover:border-brand/40 hover:text-brand-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                                            >
                                                Ubah
                                            </a>

                                            @if ($item->id !== Auth::id())
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.users.toggle-active', $item) }}"
                                                    onsubmit="return confirm(@js($item->is_active ? 'Nonaktifkan akun ' . $item->name . '? Akun nonaktif tidak dapat masuk ke sistem.' : 'Aktifkan kembali akun ' . $item->name . '?'))"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex min-h-[44px] items-center rounded-lg border px-3 text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand {{ $item->is_active ? 'border-red-200 bg-red-50/70 text-red-700 hover:bg-red-100' : 'border-brand/30 bg-brand-soft text-brand-ink hover:bg-brand/15' }}"
                                                    >
                                                        {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="border-t border-stone-line px-6 py-4">
                        {{ $users->links() }}
                    </div>
                @endif
            @else
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-semibold text-ink">Tidak ada akun yang cocok dengan filter saat ini.</p>
                    <p class="mt-1 text-xs text-ink-muted">
                        Ubah kata kunci pencarian atau tambahkan akun pengguna baru.
                    </p>
                    <div class="mt-4 flex justify-center gap-2">
                        @if (request()->hasAny(['search', 'role', 'status']))
                            <a
                                href="{{ route('admin.users.index') }}"
                                class="inline-flex min-h-[44px] items-center rounded-xl border border-stone-line bg-white px-4 text-xs font-semibold text-ink hover:bg-alabaster"
                            >
                                Reset Filter
                            </a>
                        @endif
                        <a
                            href="{{ route('admin.users.create') }}"
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-4 text-xs font-semibold text-white hover:bg-brand-hover"
                        >
                            Tambah Pengguna
                        </a>
                    </div>
                </div>
            @endif
        </section>

        @if (Route::has('admin.users.delegate-admin'))
            @include('shared-core::users._delegate-admin', [
                'delegationCandidates' => $delegationCandidates,
            ])
        @endif
    </div>
</x-app-layout>
