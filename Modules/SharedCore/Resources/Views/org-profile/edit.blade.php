<x-app-layout>
    <x-slot name="header">Profil &amp; Cap Organisasi</x-slot>

    <div class="mx-auto max-w-6xl space-y-6 pb-8">
        <div>
            <h2 class="text-xl font-bold tracking-tight text-ink">Profil &amp; Cap Resmi Organisasi</h2>
            <p class="mt-1 text-sm text-ink-muted">
                Data identitas PD Pemuda Persis Kab. Bandung dan berkas cap PNG transparan untuk pengesahan surat keluar.
            </p>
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

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <section class="surface-card p-6 lg:col-span-7">
                <form
                    method="POST"
                    action="{{ route('admin.org-profile.update') }}"
                    enctype="multipart/form-data"
                    class="space-y-5"
                    x-data="{
                        previewUrl: null,
                        fileName: '',
                        clientError: '',
                        clearPreview() {
                            if (this.previewUrl) {
                                URL.revokeObjectURL(this.previewUrl);
                                this.previewUrl = null;
                            }
                            this.fileName = '';
                        },
                        handleFile(event) {
                            this.clientError = '';
                            this.clearPreview();
                            const file = event.target.files?.[0];
                            if (!file) {
                                return;
                            }
                            if (file.type !== 'image/png' && !file.name.toLowerCase().endsWith('.png')) {
                                this.clientError = 'Format berkas harus PNG (.png).';
                                event.target.value = '';
                                return;
                            }
                            if (file.size > 2 * 1024 * 1024) {
                                this.clientError = 'Ukuran berkas melebihi batas maksimal 2 MB.';
                                event.target.value = '';
                                return;
                            }
                            this.fileName = file.name;
                            this.previewUrl = URL.createObjectURL(file);
                        }
                    }"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="org_name" class="block text-sm font-semibold text-ink">
                            Nama Organisasi <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="org_name"
                            name="org_name"
                            type="text"
                            required
                            value="{{ old('org_name', $profile->org_name) }}"
                            placeholder="PD Pemuda Persis Kabupaten Bandung"
                            class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                        >
                        @error('org_name')
                            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="address" class="block text-sm font-semibold text-ink">Alamat Sekretariat</label>
                        <textarea
                            id="address"
                            name="address"
                            rows="3"
                            placeholder="Alamat kantor PD Pemuda Persis Kab. Bandung"
                            class="mt-1.5 block w-full rounded-xl border border-stone-line bg-white px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                        >{{ old('address', $profile->address) }}</textarea>
                        @error('address')
                            <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="block text-sm font-semibold text-ink">Nomor Telepon</label>
                            <input
                                id="phone"
                                name="phone"
                                type="text"
                                value="{{ old('phone', $profile->phone) }}"
                                placeholder="Contoh: 022-594xxxx"
                                class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                            >
                            @error('phone')
                                <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-semibold text-ink">Email Resmi</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email', $profile->email) }}"
                                placeholder="sekretariat@domain.org"
                                class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-stone-line bg-white px-3.5 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20"
                            >
                            @error('email')
                                <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="border-t border-stone-line pt-5">
                        <label for="stamp" class="block text-sm font-semibold text-ink">
                            Unggah Cap Organisasi (PNG Transparan)
                        </label>
                        <p class="mt-0.5 text-xs text-ink-muted">
                            Opsional jika hanya memperbarui profil. Format PNG asli, ukuran maksimal 2 MB, dimensi 80x80 hingga 3000x3000 piksel.
                        </p>

                        <div class="mt-3 rounded-xl border border-dashed border-stone-line bg-alabaster/70 p-4">
                            <input
                                id="stamp"
                                name="stamp"
                                type="file"
                                accept="image/png,.png"
                                @change="handleFile($event)"
                                class="block w-full text-sm text-ink file:mr-4 file:min-h-[44px] file:cursor-pointer file:rounded-xl file:border-0 file:bg-white file:px-4 file:py-2 file:text-xs file:font-semibold file:text-ink file:shadow-sm hover:file:bg-stone-soft"
                            >

                            <template x-if="clientError">
                                <p role="alert" class="mt-2 text-xs font-medium text-red-700" x-text="clientError"></p>
                            </template>

                            <template x-if="previewUrl">
                                <div class="mt-4 flex items-center gap-4 rounded-xl border border-stone-line bg-white p-3">
                                    <img
                                        :src="previewUrl"
                                        alt="Pratinjau cap organisasi baru"
                                        width="72"
                                        height="72"
                                        class="h-16 w-16 shrink-0 rounded-lg border border-stone-line bg-alabaster object-contain p-1"
                                    >
                                    <div class="min-w-0 text-xs">
                                        <p class="font-semibold text-ink">Berkas siap diunggah</p>
                                        <p class="mt-0.5 truncate text-ink-muted" x-text="fileName"></p>
                                    </div>
                                </div>
                            </template>
                        </div>

                        @error('stamp')
                            <p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end border-t border-stone-line pt-5">
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] items-center rounded-xl bg-brand px-5 text-sm font-semibold text-white transition-[transform,background-color] duration-150 ease-spring hover:-translate-y-0.5 hover:bg-brand-hover active:translate-y-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2"
                        >
                            Simpan Profil &amp; Cap
                        </button>
                    </div>
                </form>
            </section>

            <aside class="space-y-6 lg:col-span-5">
                <section aria-label="Status cap organisasi tersimpan" class="surface-card p-6">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-ink">Cap Organisasi Aktif</h3>
                        @if ($hasStamp)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand-ink">
                                <span class="h-1.5 w-1.5 rounded-full bg-brand" aria-hidden="true"></span>
                                Tersedia
                            </span>
                        @else
                            <span class="inline-flex rounded-full bg-ochre-bg px-2.5 py-0.5 text-xs font-semibold text-ochre">
                                Belum diunggah
                            </span>
                        @endif
                    </div>

                    @if ($hasStamp && $stampUrl)
                        <div class="mt-4 flex flex-col items-center justify-center rounded-xl border border-stone-line bg-stone-soft/80 p-6">
                            <img
                                src="{{ $stampUrl }}"
                                alt="Cap resmi {{ $profile->org_name }}"
                                width="160"
                                height="160"
                                class="h-36 w-36 object-contain"
                            >
                        </div>

                        @if ($profile->updated_at)
                            <p class="mt-3 text-xs text-ink-muted">
                                Diperbarui {{ $profile->updated_at->format('d/m/Y H:i') }}
                                @if ($profile->updatedBy)
                                    oleh {{ $profile->updatedBy->name }}
                                @endif
                            </p>
                        @endif

                        <form
                            method="POST"
                            action="{{ route('admin.org-profile.stamp.destroy') }}"
                            class="mt-4"
                            onsubmit="return confirm('Nonaktifkan cap organisasi yang aktif saat ini?')"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-red-200 bg-red-50/70 px-4 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                            >
                                Nonaktifkan Cap Aktif
                            </button>
                        </form>
                    @else
                        <div class="mt-4 rounded-xl border border-dashed border-stone-line bg-alabaster/70 p-6 text-center">
                            <p class="text-sm font-semibold text-ink">Cap organisasi belum tersedia</p>
                            <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                                Unggah gambar cap berformat PNG transparan melalui formulir di samping agar dapat dibubuhkan pada surat keluar final.
                            </p>
                        </div>
                    @endif
                </section>

                <section aria-label="Ketentuan berkas cap" class="surface-card p-6">
                    <h3 class="text-sm font-semibold text-ink">Ketentuan Berkas Cap</h3>
                    <ul class="mt-3 list-disc space-y-1.5 pl-5 text-xs leading-relaxed text-ink-muted">
                        <li>Gunakan gambar PNG asli berlatar belakang transparan agar menyatu rapi pada surat resmi.</li>
                        <li>Berkas disimpan pada penyimpanan privat server dan tidak dapat diakses langsung melalui URL publik.</li>
                        <li>Mengunggah cap baru otomatis menggantikan cap aktif untuk penerbitan surat selanjutnya.</li>
                    </ul>
                </section>
            </aside>
        </div>
    </div>
</x-app-layout>
