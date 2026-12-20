<x-app-layout>
    <x-slot name="header">{{ $activity ? 'Ubah Kegiatan' : 'Buat Draf Kegiatan' }}</x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
        <nav aria-label="Breadcrumb">
            <a href="{{ route('kegiatan.management.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-pine hover:underline">
                &larr; Kembali ke Daftar Kegiatan
            </a>
        </nav>

        <form
            method="POST"
            action="{{ $activity ? route('kegiatan.management.update', $activity) : route('kegiatan.management.store') }}"
            enctype="multipart/form-data"
            class="space-y-6"
        >
            @csrf
            @if ($activity)
                @method('PUT')
            @endif

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="border-b border-gray-100 pb-4">
                    <h2 class="text-base font-bold text-gray-900">Informasi kegiatan</h2>
                    <p class="mt-1 text-sm text-gray-600">Isi informasi umum kegiatan. Persetujuan rapat tetap dilakukan di luar aplikasi.</p>
                </div>

                <div class="mt-6 space-y-6">
                    <div>
                        <label for="name" class="block text-sm font-semibold text-gray-900">Nama kegiatan <span class="text-red-600">*</span></label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $activity?->name) }}"
                            maxlength="255"
                            required
                            class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                        >
                        @error('name')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="department_id" class="block text-sm font-semibold text-gray-900">Bidang penyelenggara <span class="text-red-600">*</span></label>
                        <select
                            id="department_id"
                            name="department_id"
                            required
                            class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                        >
                            <option value="">Pilih bidang</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((string) old('department_id', $activity?->department_id) === (string) $department->id)>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('department_id')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="speaker_name" class="block text-sm font-semibold text-gray-900">Pemateri</label>
                            <input
                                id="speaker_name"
                                name="speaker_name"
                                type="text"
                                value="{{ old('speaker_name', $activity?->speaker_name) }}"
                                maxlength="255"
                                class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                            >
                            @error('speaker_name')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="contact_person" class="block text-sm font-semibold text-gray-900">Narahubung</label>
                            <input
                                id="contact_person"
                                name="contact_person"
                                type="text"
                                value="{{ old('contact_person', $activity?->contact_person) }}"
                                maxlength="255"
                                class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                            >
                            @error('contact_person')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="quota" class="block text-sm font-semibold text-gray-900">Kuota</label>
                        <input
                            id="quota"
                            name="quota"
                            type="number"
                            min="0"
                            value="{{ old('quota', $activity?->quota ?? 0) }}"
                            required
                            class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine sm:max-w-xs"
                        >
                        <p class="mt-1 text-xs text-gray-500">Jika kuota penuh, pendaftar berikutnya masuk daftar tunggu.</p>
                        @error('quota')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-semibold text-gray-900">Deskripsi</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="5"
                            maxlength="10000"
                            class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                        >{{ old('description', $activity?->description) }}</textarea>
                        @error('description')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="border-t border-gray-100 pt-6">
                        <label for="poster" class="block text-sm font-semibold text-gray-900">Poster kegiatan (opsional)</label>
                        <p class="mt-1 text-xs text-gray-500">
                            Unggah gambar JPG, PNG, atau WebP maksimal 2 MB. Jika tidak diunggah, detail kegiatan memakai tampilan hijau default.
                        </p>

                        @if ($activity?->posterUrl())
                            <img
                                src="{{ $activity->posterUrl() }}"
                                alt="Poster {{ $activity->name }}"
                                class="mt-3 h-40 w-full rounded-xl border border-gray-200 object-cover"
                            >
                            <label class="mt-3 inline-flex items-center gap-2 text-sm font-medium text-gray-700">
                                <input
                                    type="checkbox"
                                    name="remove_poster"
                                    value="1"
                                    @checked(old('remove_poster'))
                                    class="rounded border-gray-300 text-red-600 focus:ring-red-500"
                                >
                                Hapus poster dan gunakan tampilan hijau default
                            </label>
                        @endif

                        <input
                            id="poster"
                            name="poster"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="mt-3 block w-full text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-pine file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-pine-deep"
                        >
                        @error('poster')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <section
                class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8"
                x-data="activitySessionForm(@js($sessionRows))"
            >
                <div class="flex flex-col gap-3 border-b border-gray-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Sesi kegiatan</h2>
                        <p class="mt-1 text-sm text-gray-600">
                            Minimal satu sesi. Jadwal, mode presensi, dan lokasi/tautan meeting ditetapkan per sesi.
                        </p>
                    </div>
                    <button
                        type="button"
                        x-on:click="addSession()"
                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl border border-pine px-4 py-2.5 text-sm font-semibold text-pine hover:bg-pine/5"
                    >
                        + Tambah Sesi
                    </button>
                </div>

                @php
                    $sessionErrorKeys = collect($errors->keys())
                        ->filter(fn (string $key): bool => $key === 'sessions' || str_starts_with($key, 'sessions.'))
                        ->values();
                @endphp

                @if ($sessionErrorKeys->isNotEmpty())
                    <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        <p class="font-semibold">Periksa kembali data sesi:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5">
                            @foreach ($sessionErrorKeys as $key)
                                @foreach ($errors->get($key) as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="space-y-4">
                    <template x-for="(session, index) in sessions" :key="session.key">
                        <fieldset class="space-y-4 rounded-xl border border-gray-200 p-4 sm:p-5">
                            <legend class="px-1 text-sm font-semibold text-gray-900" x-text="session.name || 'Sesi baru'"></legend>

                            <input type="hidden" :name="`sessions[${index}][id]`" :value="session.id">

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label :for="`session-name-${index}`" class="block text-sm font-semibold text-gray-900">Nama sesi <span class="text-red-600">*</span></label>
                                    <input
                                        :id="`session-name-${index}`"
                                        :name="`sessions[${index}][name]`"
                                        type="text"
                                        x-model="session.name"
                                        maxlength="255"
                                        required
                                        class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                                    >
                                </div>
                                <div>
                                    <label :for="`session-mode-${index}`" class="block text-sm font-semibold text-gray-900">Mode pelaksanaan <span class="text-red-600">*</span></label>
                                    <select
                                        :id="`session-mode-${index}`"
                                        :name="`sessions[${index}][mode]`"
                                        x-model="session.mode"
                                        required
                                        class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                                    >
                                        <option value="offline">Offline</option>
                                        <option value="online">Online</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <label :for="`session-start-${index}`" class="block text-sm font-semibold text-gray-900">Waktu mulai <span class="text-red-600">*</span></label>
                                    <input
                                        :id="`session-start-${index}`"
                                        :name="`sessions[${index}][start_datetime]`"
                                        type="datetime-local"
                                        x-model="session.start_datetime"
                                        required
                                        class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                                    >
                                </div>
                                <div>
                                    <label :for="`session-end-${index}`" class="block text-sm font-semibold text-gray-900">Waktu selesai</label>
                                    <input
                                        :id="`session-end-${index}`"
                                        :name="`sessions[${index}][end_datetime]`"
                                        type="datetime-local"
                                        x-model="session.end_datetime"
                                        :min="session.start_datetime"
                                        class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                                    >
                                    <p class="mt-1 text-xs text-gray-500">Kosongkan jika belum ditentukan. Jika diisi, harus setelah waktu mulai.</p>
                                </div>
                            </div>

                            <div x-show="session.mode === 'offline'">
                                <label :for="`session-location-${index}`" class="block text-sm font-semibold text-gray-900">Lokasi sesi <span class="text-red-600">*</span></label>
                                <input
                                    :id="`session-location-${index}`"
                                    :name="`sessions[${index}][location]`"
                                    type="text"
                                    x-model="session.location"
                                    maxlength="255"
                                    :required="session.mode === 'offline'"
                                    class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                                >
                                <p class="mt-1 text-xs text-gray-500">Peserta sesi offline menandatangani lembar kehadiran fisik.</p>
                            </div>

                            <div x-show="session.mode === 'online'">
                                <label :for="`session-meeting-url-${index}`" class="block text-sm font-semibold text-gray-900">Tautan meeting <span class="text-red-600">*</span></label>
                                <input
                                    :id="`session-meeting-url-${index}`"
                                    :name="`sessions[${index}][meeting_url]`"
                                    type="url"
                                    x-model="session.meeting_url"
                                    maxlength="2048"
                                    :required="session.mode === 'online'"
                                    class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                                >
                                <p class="mt-1 text-xs text-gray-500">Kehadiran dicatat dari laporan platform meeting, bukan dari membuka tautan.</p>
                            </div>

                            <div class="flex justify-end border-t border-gray-100 pt-3">
                                <button
                                    type="button"
                                    x-on:click="removeSession(index)"
                                    :disabled="sessions.length === 1"
                                    class="inline-flex min-h-[36px] items-center rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50 disabled:border-gray-200 disabled:text-gray-400 disabled:hover:bg-transparent"
                                >
                                    Hapus sesi
                                </button>
                            </div>
                        </fieldset>
                    </template>
                </div>

                <p class="text-xs text-gray-500">
                    Jadwal kegiatan pada katalog mengikuti sesi paling awal. Sesi yang sudah memiliki catatan presensi tidak dapat dihapus.
                </p>
            </section>

            <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                <a
                    href="{{ route('kegiatan.management.index') }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Kembali
                </a>
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-pine px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-pine-deep"
                >
                    {{ $activity ? 'Simpan Perubahan' : 'Simpan sebagai Draf' }}
                </button>
            </div>
        </form>
    </div>

    <script>
        function activitySessionForm(initialSessions) {
            let nextKey = 0;

            const normalize = (session) => ({
                key: 'session-' + (++nextKey),
                id: session.id ?? '',
                name: session.name ?? '',
                start_datetime: session.start_datetime ?? '',
                end_datetime: session.end_datetime ?? '',
                mode: session.mode ?? 'offline',
                location: session.location ?? '',
                meeting_url: session.meeting_url ?? '',
            });

            return {
                sessions: initialSessions.map(normalize),
                addSession() {
                    this.sessions.push(normalize({ name: 'Sesi ' + (this.sessions.length + 1) }));
                },
                removeSession(index) {
                    if (this.sessions.length > 1) {
                        this.sessions.splice(index, 1);
                    }
                },
            };
        }
    </script>
</x-app-layout>
