<section aria-label="Pelimpahan akses Admin" class="surface-card overflow-hidden">
    <div class="border-b border-stone-line px-6 py-4">
        <h3 class="text-sm font-semibold text-ink">Pelimpahan Akses Super Admin</h3>
        <p class="mt-0.5 text-xs text-ink-muted">
            Akun Admin tidak otomatis berpindah saat pergantian periode. Tetapkan akun pengganti secara eksplisit dan nonaktifkan akun lama bila serah terima sudah selesai.
        </p>
    </div>

    <div class="p-6">
        @if ($delegationCandidates->isNotEmpty())
            <form
                method="POST"
                action="{{ route('admin.users.delegate-admin') }}"
                class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-end"
                onsubmit="return confirm('Lanjutkan pelimpahan akses Super Admin kepada akun terpilih?')"
            >
                @csrf

                <div class="lg:col-span-5">
                    <label for="target_user_id" class="block text-xs font-semibold text-ink-muted">
                        Pilih Akun Penerima Akses Admin
                    </label>
                    <select
                        id="target_user_id"
                        name="target_user_id"
                        required
                        class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                    >
                        <option value="">Pilih pengguna aktif...</option>
                        @foreach ($delegationCandidates as $candidate)
                            <option value="{{ $candidate->id }}" @selected((string) old('target_user_id') === (string) $candidate->id)>
                                {{ $candidate->name }} ({{ $candidate->email }}{{ $candidate->npa ? ', NPA ' . $candidate->npa : '' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-4">
                    <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm text-ink">
                        <input
                            type="checkbox"
                            name="deactivate_current_admin"
                            value="1"
                            @checked(old('deactivate_current_admin'))
                            class="h-4 w-4 rounded border-stone-line text-brand focus:ring-brand"
                        >
                        <span>Nonaktifkan akun saya setelah pelimpahan</span>
                    </label>
                </div>

                <div class="lg:col-span-3 lg:text-right">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-pine px-4 text-sm font-semibold text-white transition-colors duration-150 hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 lg:w-auto"
                    >
                        Limpahkan Akses
                    </button>
                </div>
            </form>
        @else
            <p class="text-sm text-ink-muted">
                Belum ada akun pengguna aktif lain yang dapat menerima pelimpahan akses Admin. Tambahkan akun baru terlebih dahulu.
            </p>
        @endif
    </div>
</section>
