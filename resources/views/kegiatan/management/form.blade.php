<x-app-layout>
    <x-slot name="header">{{ $activity ? 'Ubah Kegiatan' : 'Buat Draf Kegiatan' }}</x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
        <nav aria-label="Breadcrumb">
            <a href="{{ route('kegiatan.management.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-pine hover:underline">
                &larr; Kembali ke Daftar Kegiatan
            </a>
        </nav>

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Form ini memakai jadwal utama pada data kegiatan yang tersedia saat ini. Pengelolaan jadwal dan mode per sesi akan dihubungkan setelah skema sesi disepakati.
        </div>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <form
                method="POST"
                action="{{ $activity ? route('kegiatan.management.update', $activity) : route('kegiatan.management.store') }}"
                class="space-y-6"
            >
                @csrf
                @if ($activity)
                    @method('PUT')
                @endif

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
                        <label for="start_datetime" class="block text-sm font-semibold text-gray-900">Waktu mulai <span class="text-red-600">*</span></label>
                        <input
                            id="start_datetime"
                            name="start_datetime"
                            type="datetime-local"
                            value="{{ old('start_datetime', $activity?->start_datetime?->format('Y-m-d\TH:i')) }}"
                            required
                            class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                        >
                        @error('start_datetime')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="end_datetime" class="block text-sm font-semibold text-gray-900">Waktu selesai</label>
                        <input
                            id="end_datetime"
                            name="end_datetime"
                            type="datetime-local"
                            value="{{ old('end_datetime', $activity?->end_datetime?->format('Y-m-d\TH:i')) }}"
                            class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                        >
                        @error('end_datetime')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="location" class="block text-sm font-semibold text-gray-900">Lokasi utama <span class="text-red-600">*</span></label>
                    <input
                        id="location"
                        name="location"
                        type="text"
                        value="{{ old('location', $activity?->location) }}"
                        maxlength="255"
                        required
                        class="mt-1.5 w-full rounded-xl border-gray-300 text-sm text-gray-900 shadow-sm focus:border-pine focus:ring-pine"
                    >
                    @error('location')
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

                <div class="flex flex-col-reverse justify-end gap-3 border-t border-gray-100 pt-5 sm:flex-row">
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
        </section>
    </div>
</x-app-layout>
