<x-app-layout>
    <x-slot name="header">Profil Saya</x-slot>

    @php
        $hasCustomPhoto = $user->hasProfilePhoto();
        $avatarUrl = $user->avatarUrl();
        $roleLabel = $userRole?->name ?? 'Pengguna';
        $extraRoles = $user->roles->skip(1);
        $branchLabel = $user->provincialBranch?->name ?? ($isMemberOnly ? 'Belum dipilih' : 'Tidak terikat PC');
    @endphp

    <div
        x-data="profilePhotoManager({
            savedUrl: @js($avatarUrl),
            hasCustomPhoto: @js($hasCustomPhoto),
            hasServerError: @js($errors->has('photo')),
            maxBytes: 2097152,
            minWidth: 80,
            minHeight: 80,
            maxWidth: 4096,
            maxHeight: 4096
        })"
        class="mx-auto max-w-5xl space-y-5 pb-10"
    >
        @if (session('status') === 'profile-updated')
            <div
                role="status"
                aria-live="polite"
                class="squircle flex items-center gap-2.5 rounded-2xl border border-brand/25 bg-brand-soft px-4 py-3 text-sm font-medium text-brand-ink"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span>
                    {{ session('photo_updated') ? 'Foto profil berhasil diperbarui.' : 'Perubahan informasi akun berhasil disimpan.' }}
                </span>
            </div>
        @endif

        @if (session('status') === 'photo-deleted')
            <div
                role="status"
                aria-live="polite"
                class="squircle flex items-center gap-2.5 rounded-2xl border border-brand/25 bg-brand-soft px-4 py-3 text-sm font-medium text-brand-ink"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span>Foto profil berhasil dihapus. Avatar kembali menggunakan logo bawaan Pemuda Persis.</span>
            </div>
        @endif

        @if (session('status') === 'password-updated')
            <div
                role="status"
                aria-live="polite"
                class="squircle flex items-center gap-2.5 rounded-2xl border border-brand/25 bg-brand-soft px-4 py-3 text-sm font-medium text-brand-ink"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span>Kata sandi akun berhasil diperbarui.</span>
            </div>
        @endif

        @if (session('error'))
            <div
                role="alert"
                aria-live="assertive"
                class="squircle flex items-center gap-2.5 rounded-2xl border border-danger-border/35 bg-danger-bg px-4 py-3 text-sm font-medium text-danger"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <aside class="min-w-0 lg:sticky lg:top-6 lg:col-span-4">
                <section aria-labelledby="profile-identity-heading" class="surface-card overflow-hidden">
                    <div class="h-1.5 w-full bg-pine" aria-hidden="true"></div>

                    <div class="p-6 text-center">
                        <div class="flex flex-col items-center">
                            <div
                                :class="showingCustomImage ? 'bg-stone-soft' : 'bg-white p-2'"
                                class="flex h-28 w-28 items-center justify-center overflow-hidden rounded-full ring-2 ring-stone-line shadow-sm transition-colors duration-200 {{ $hasCustomPhoto ? 'bg-stone-soft' : 'bg-white p-2' }}"
                            >
                                <img
                                    src="{{ $avatarUrl }}"
                                    :src="activeAvatarUrl"
                                    alt="Foto profil {{ $user->name }}"
                                    width="112"
                                    height="112"
                                    fetchpriority="high"
                                    :class="showingCustomImage ? 'object-cover' : 'object-contain'"
                                    class="h-full w-full {{ $hasCustomPhoto ? 'object-cover' : 'object-contain' }}"
                                />
                            </div>

                            <span
                                x-show="previewUrl"
                                x-cloak
                                class="mt-3 inline-flex rounded-full bg-brand-soft px-2.5 py-0.5 text-xs font-semibold text-brand-ink"
                            >
                                Pratinjau foto baru
                            </span>

                            <h2 id="profile-identity-heading" class="mt-4 text-base font-bold tracking-tight text-ink">
                                {{ $user->name }}
                            </h2>
                            <p class="mt-0.5 max-w-full break-all text-xs text-ink-muted">
                                {{ $user->email }}
                            </p>

                            <div class="mt-3 flex flex-wrap items-center justify-center gap-1.5">
                                <span class="inline-flex items-center rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand-ink">
                                    {{ $roleLabel }}
                                </span>
                                @foreach ($extraRoles as $extraRole)
                                    <span class="inline-flex items-center rounded-full bg-stone-soft px-2.5 py-1 text-xs font-medium text-ink">
                                        {{ $extraRole->name }}
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        <dl class="mt-5 divide-y divide-stone-line/80 border-t border-stone-line/80 pt-3 text-left text-xs">
                            <div class="flex items-center justify-between gap-3 py-2">
                                <dt class="font-medium text-ink-muted">NPA</dt>
                                <dd class="min-w-0 truncate font-semibold tabular-nums {{ filled($user->npa) ? 'text-ink' : 'text-ink-muted' }}">
                                    {{ filled($user->npa) ? $user->npa : 'Belum diisi' }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 py-2">
                                <dt class="shrink-0 font-medium text-ink-muted">Asal PC</dt>
                                <dd class="min-w-0 truncate text-right font-semibold {{ $user->provincialBranch ? 'text-ink' : 'text-ink-muted' }}">
                                    {{ $branchLabel }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="border-t border-stone-line/80 bg-alabaster/60 p-5">
                        <form
                            method="POST"
                            action="{{ route('profile.update') }}"
                            enctype="multipart/form-data"
                            @submit="handleSubmit($event)"
                            @pageshow.window="submitting = false"
                            novalidate
                            class="space-y-3"
                        >
                            @csrf
                            @method('PATCH')

                            <input type="hidden" name="name" value="{{ $user->name }}">
                            <input type="hidden" name="email" value="{{ $user->email }}">

                            <label for="profile-photo-input" class="sr-only">
                                Pilih foto profil baru (JPG, PNG, atau WebP)
                            </label>
                            <input
                                id="profile-photo-input"
                                name="photo"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                x-ref="fileInput"
                                :aria-disabled="submitting ? 'true' : 'false'"
                                @change="handleFileChange($event)"
                                aria-describedby="profile-photo-help @error('photo') profile-photo-server-error @enderror profile-photo-client-error"
                                :aria-invalid="Boolean(clientError) || hasServerError"
                                class="sr-only"
                            >

                            <button
                                type="button"
                                :disabled="submitting"
                                @click="if (!submitting) $refs.fileInput.click()"
                                class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl border border-[#8E897B] bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition-colors duration-150 ease-spring hover:border-brand hover:bg-stone-soft/50 active:bg-stone-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 disabled:opacity-60"
                            >
                                <svg class="h-4 w-4 shrink-0 text-brand" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span x-text="previewUrl ? 'Pilih Foto Lain' : (hasCustomPhoto ? 'Ganti Foto Profil' : 'Unggah Foto Profil')">
                                    {{ $hasCustomPhoto ? 'Ganti Foto Profil' : 'Unggah Foto Profil' }}
                                </span>
                            </button>

                            <div
                                x-show="previewUrl"
                                x-cloak
                                class="space-y-2.5 rounded-xl border border-stone-line bg-white p-3"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 text-xs">
                                        <p class="truncate font-semibold text-ink" x-text="selectedFileName"></p>
                                        <p class="mt-0.5 tabular-nums text-ink-muted" x-text="selectedFileMeta"></p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="clearSelection()"
                                        :disabled="submitting"
                                        class="inline-flex min-h-[44px] shrink-0 items-center rounded-lg px-2.5 text-xs font-semibold text-ink-muted transition-colors hover:bg-stone-soft hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand disabled:opacity-50"
                                    >
                                        Batal
                                    </button>
                                </div>

                                <button
                                    type="submit"
                                    :disabled="submitting"
                                    :aria-busy="submitting ? 'true' : 'false'"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-[transform,background-color] duration-150 ease-spring hover:-translate-y-0.5 hover:bg-brand-hover active:translate-y-0 active:bg-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 disabled:opacity-60 disabled:hover:translate-y-0"
                                >
                                    <svg
                                        x-show="submitting"
                                        x-cloak
                                        class="h-4 w-4 shrink-0 motion-safe:animate-spin"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                        focusable="false"
                                    >
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan'">Simpan</span>
                                </button>
                            </div>

                            <p
                                id="profile-photo-client-error"
                                x-show="clientError"
                                x-cloak
                                role="alert"
                                aria-live="assertive"
                                class="text-xs font-medium text-danger"
                                x-text="clientError"
                            ></p>

                            @error('photo')
                                <p
                                    id="profile-photo-server-error"
                                    x-show="hasServerError"
                                    role="alert"
                                    class="text-xs font-medium text-danger"
                                >
                                    {{ $message }}
                                </p>
                            @enderror
                        </form>

                        @if ($hasCustomPhoto)
                            <div class="mt-3">
                                <button
                                    type="button"
                                    x-ref="deletePhotoTrigger"
                                    @click="openDeleteModal()"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-xl border border-danger-border/40 bg-white px-4 py-2 text-sm font-semibold text-danger transition-colors duration-150 ease-spring hover:bg-danger-bg active:bg-danger-bg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger-border focus-visible:ring-offset-2"
                                >
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    <span>Hapus Foto</span>
                                </button>
                            </div>
                        @endif

                        <p id="profile-photo-help" class="mt-3 text-center text-xs leading-relaxed text-ink-muted">
                            Format JPG, PNG, atau WebP, maks. 2 MB (80 x 80 hingga 4096 x 4096 px).
                        </p>
                    </div>
                </section>
            </aside>

            <div class="min-w-0 space-y-6 lg:col-span-8">
                <div class="surface-card p-5 sm:p-7">
                    @include('profile.partials.update-profile-information-form')
                </div>

                <div class="surface-card p-5 sm:p-7">
                    @include('profile.partials.update-password-form')
                </div>
            </div>
        </div>

        @if ($hasCustomPhoto)
            <div
                x-show="confirmDeleteOpen"
                x-cloak
                @keydown.escape.window="closeDeleteModal()"
                @keydown.tab="trapModalFocus($event)"
                role="dialog"
                aria-modal="true"
                aria-labelledby="delete-photo-title"
                aria-describedby="delete-photo-description"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto p-4"
            >
                <div
                    @click="closeDeleteModal()"
                    class="fixed inset-0 bg-pine-deep/55 backdrop-blur-[2px]"
                    aria-hidden="true"
                ></div>

                <div
                    x-ref="deleteDialogPanel"
                    class="squircle relative z-10 my-auto w-full max-w-md rounded-2xl border border-stone-line bg-white p-6 shadow-xl"
                >
                    <h2 id="delete-photo-title" class="text-base font-bold text-ink">
                        Hapus foto profil?
                    </h2>
                    <p id="delete-photo-description" class="mt-2 text-sm leading-relaxed text-ink-muted">
                        Foto profil tersimpan akan dihapus dari akun Anda, lalu avatar kembali menggunakan logo Pemuda Persis.
                    </p>

                    <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            x-ref="cancelDeleteBtn"
                            @click="closeDeleteModal()"
                            :disabled="deleting"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-[#8E897B] bg-white px-4 py-2 text-sm font-semibold text-ink transition-colors duration-150 ease-spring hover:bg-alabaster active:bg-stone-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 disabled:opacity-60 sm:w-auto"
                        >
                            Batal
                        </button>

                        <form
                            method="POST"
                            action="{{ route('profile.photo.destroy') }}"
                            @submit="deleting = true"
                            class="w-full sm:w-auto"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                :disabled="deleting"
                                :aria-busy="deleting ? 'true' : 'false'"
                                class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl bg-danger px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 ease-spring hover:bg-[#7F1D1D] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger-border focus-visible:ring-offset-2 disabled:opacity-60 sm:w-auto"
                            >
                                <svg
                                    x-show="deleting"
                                    x-cloak
                                    class="h-4 w-4 shrink-0 motion-safe:animate-spin"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                    focusable="false"
                                >
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span x-text="deleting ? 'Menghapus...' : 'Ya, Hapus Foto'">Ya, Hapus Foto</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script>
        function registerProfilePhotoManager() {
            window.Alpine.data('profilePhotoManager', (config) => ({
                savedUrl: config.savedUrl,
                hasCustomPhoto: Boolean(config.hasCustomPhoto),
                hasServerError: Boolean(config.hasServerError),
                maxBytes: config.maxBytes,
                minWidth: config.minWidth,
                minHeight: config.minHeight,
                maxWidth: config.maxWidth,
                maxHeight: config.maxHeight,

                previewUrl: null,
                selectedFileName: '',
                selectedFileMeta: '',
                clientError: '',
                validationToken: 0,
                submitting: false,
                confirmDeleteOpen: false,
                deleting: false,
                lastFocusedElement: null,

                get activeAvatarUrl() {
                    return this.previewUrl || this.savedUrl;
                },

                get showingCustomImage() {
                    return Boolean(this.previewUrl) || this.hasCustomPhoto;
                },

                handleFileChange(event) {
                    if (this.submitting) {
                        return;
                    }
                    const file = event.target.files?.[0] || null;
                    this.validateAndPreview(file);
                },

                validateAndPreview(file) {
                    const token = ++this.validationToken;
                    this.clientError = '';
                    this.hasServerError = false;

                    if (!file) {
                        this.clearSelection();
                        return;
                    }

                    const allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
                    const lowerName = file.name.toLowerCase();
                    const allowedExt = /\.(jpe?g|png|webp)$/.test(lowerName);

                    if (!allowedMimes.includes(file.type) && !(file.type === '' && allowedExt)) {
                        this.rejectFile('Format foto tidak didukung. Pilih gambar JPG, PNG, atau WebP.');
                        return;
                    }

                    if (file.size > this.maxBytes) {
                        this.rejectFile('Ukuran foto melebihi batas maksimal 2 MB.');
                        return;
                    }

                    const objectUrl = URL.createObjectURL(file);
                    const probe = new Image();

                    probe.onload = () => {
                        if (token !== this.validationToken) {
                            URL.revokeObjectURL(objectUrl);
                            return;
                        }

                        const width = probe.naturalWidth;
                        const height = probe.naturalHeight;

                        if (width < this.minWidth || height < this.minHeight) {
                            URL.revokeObjectURL(objectUrl);
                            this.rejectFile('Dimensi foto terlalu kecil. Minimal 80 x 80 piksel.');
                            return;
                        }

                        if (width > this.maxWidth || height > this.maxHeight) {
                            URL.revokeObjectURL(objectUrl);
                            this.rejectFile('Dimensi foto terlalu besar. Maksimal 4096 x 4096 piksel.');
                            return;
                        }

                        this.revokePreviewUrl();
                        this.previewUrl = objectUrl;
                        this.selectedFileName = file.name;
                        this.selectedFileMeta = `${this.formatFileSize(file.size)}, ${width} x ${height} px`;
                    };

                    probe.onerror = () => {
                        URL.revokeObjectURL(objectUrl);
                        if (token !== this.validationToken) {
                            return;
                        }
                        this.rejectFile('Berkas gambar tidak dapat dibaca atau rusak.');
                    };

                    probe.src = objectUrl;
                },

                rejectFile(message) {
                    this.clearSelection();
                    this.clientError = message;
                },

                clearSelection() {
                    this.validationToken++;
                    this.revokePreviewUrl();
                    this.selectedFileName = '';
                    this.selectedFileMeta = '';
                    if (this.$refs.fileInput) {
                        this.$refs.fileInput.value = '';
                    }
                },

                revokePreviewUrl() {
                    if (this.previewUrl) {
                        URL.revokeObjectURL(this.previewUrl);
                        this.previewUrl = null;
                    }
                },

                formatFileSize(bytes) {
                    if (bytes < 1024) {
                        return `${bytes} B`;
                    }
                    if (bytes < 1024 * 1024) {
                        return `${(bytes / 1024).toFixed(1)} KB`;
                    }
                    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
                },

                handleSubmit(event) {
                    if (this.submitting) {
                        event.preventDefault();
                        return;
                    }

                    const hasFile = Boolean(this.$refs.fileInput?.files?.length);
                    if (!hasFile || this.clientError) {
                        event.preventDefault();
                        if (!this.clientError) {
                            this.clientError = 'Pilih foto profil terlebih dahulu sebelum menyimpan.';
                        }
                        return;
                    }

                    this.submitting = true;
                },

                openDeleteModal() {
                    this.lastFocusedElement = document.activeElement;
                    this.confirmDeleteOpen = true;
                    this.$nextTick(() => {
                        this.$refs.cancelDeleteBtn?.focus();
                    });
                },

                closeDeleteModal() {
                    if (!this.confirmDeleteOpen || this.deleting) {
                        return;
                    }
                    this.confirmDeleteOpen = false;
                    this.$nextTick(() => {
                        this.lastFocusedElement?.focus();
                    });
                },

                trapModalFocus(event) {
                    if (!this.confirmDeleteOpen || !this.$refs.deleteDialogPanel) {
                        return;
                    }

                    const focusable = Array.from(
                        this.$refs.deleteDialogPanel.querySelectorAll(
                            'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
                        )
                    );
                    if (focusable.length === 0) {
                        return;
                    }

                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];

                    if (event.shiftKey && document.activeElement === first) {
                        event.preventDefault();
                        last.focus();
                    } else if (!event.shiftKey && document.activeElement === last) {
                        event.preventDefault();
                        first.focus();
                    }
                },

                destroy() {
                    this.revokePreviewUrl();
                },
            }));
        }

        if (window.Alpine) {
            registerProfilePhotoManager();
        } else {
            document.addEventListener('alpine:init', registerProfilePhotoManager);
        }
    </script>
</x-app-layout>
