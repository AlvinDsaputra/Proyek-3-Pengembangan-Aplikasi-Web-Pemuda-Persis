<x-kegiatan-shell title="Catat Presensi Sesi">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="surface-card p-6">
            <a class="text-brand underline" href="{{ route('kegiatan.attendance.index') }}">Kembali ke daftar sesi</a>
            <h1 class="mt-4 text-2xl font-bold text-ink">{{ $session->activity->name }} — {{ $session->name }}</h1>
            <p class="mt-2 text-ink-muted">{{ $session->start_datetime->format('d/m/Y H:i') }} WIB · {{ $session->modeLabel() }}</p>
            <p class="mt-2">{{ $session->mode === 'offline' ? 'Gunakan lembar kehadiran fisik yang ditandatangani peserta.' : 'Gunakan laporan peserta dari platform meeting. Membuka tautan meeting tidak otomatis dihitung hadir.' }}</p>
        </header>
        @if (session('success'))<div role="status" class="rounded-xl bg-emerald-50 p-4 text-emerald-800">{{ session('success') }}</div>@endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl bg-red-50 p-4 text-red-800"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('kegiatan.attendance.update', ['session' => $session, 'page' => $registrations->currentPage()]) }}" class="surface-card space-y-6 p-6">
            @csrf
            @method('PUT')
            <p class="text-sm text-ink-muted">Hanya peserta terdaftar ditampilkan. Status tetap Belum diputuskan sampai hasil pencocokan diisi. Tombol simpan berlaku untuk peserta pada halaman ini.</p>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b"><th class="p-3">Nama / NPA</th><th class="p-3">PC</th><th class="p-3">Kehadiran</th><th class="p-3">Terakhir dicatat</th></tr></thead>
                    <tbody>
                    @forelse ($registrations as $registration)
                        @php($attendance = $registration->attendances->first())
                        <tr class="border-b">
                            <td class="p-3">{{ $registration->name }}<br>{{ $registration->npa }}
                                <input type="hidden" name="attendances[{{ $registration->id }}][registration_id]" value="{{ $registration->id }}">
                            </td>
                            <td class="p-3">{{ $registration->branch?->name ?? $registration->asal_pc_code }}</td>
                            <td class="p-3">
                                <label class="sr-only" for="attendance-{{ $registration->id }}">Kehadiran {{ $registration->name }}</label>
                                <select id="attendance-{{ $registration->id }}" name="attendances[{{ $registration->id }}][status]" class="rounded-xl border-stone-line">
                                    @foreach (['pending' => 'Belum diputuskan', 'present' => 'Hadir', 'absent' => 'Tidak Hadir'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('attendances.'.$registration->id.'.status', $attendance?->status ?? 'pending') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-3">{{ $attendance?->recorder?->name ?? '—' }}<br>{{ $attendance?->recorded_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-6">Belum ada peserta terdaftar.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div>
                <label for="exception_notes" class="block font-semibold text-ink">Catatan pengecualian</label>
                <p class="mt-1 text-sm text-ink-muted">Catat nama pada lembar/laporan yang tidak terdaftar dan penjelasannya. Catatan ini tidak menambahkan peserta baru.</p>
                <textarea id="exception_notes" name="exception_notes" rows="4" maxlength="10000" class="mt-2 w-full rounded-xl border-stone-line">{{ old('exception_notes', $session->exception_notes) }}</textarea>
            </div>
            <button class="rounded-xl bg-pine px-5 py-3 font-semibold text-white">Simpan presensi halaman ini</button>
        </form>
        {{ $registrations->links() }}
    </div>
</x-kegiatan-shell>

