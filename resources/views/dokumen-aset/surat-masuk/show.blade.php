<x-app-layout>
    <x-slot name="header">Detail Surat Masuk</x-slot>

    <div class="py-4">
        <div class="max-w-3xl mx-auto space-y-4">

            @if (session('success'))
                <div class="p-4 bg-green-100 text-green-800 text-sm rounded-xl">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-red-50 text-red-700 text-sm rounded-xl">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">

                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-lg font-semibold text-ink">
                        {{ $letter->subject }}
                    </h2>

                    @include('dokumen-aset.surat-masuk.partials.status-badge', [
                        'status' => $letter->status,
                    ])
                </div>

                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-ink-muted">No. Surat</dt>
                        <dd class="mt-1 text-ink">{{ $letter->letter_number }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs text-ink-muted">Tanggal Diterima</dt>
                        <dd class="mt-1 text-ink">
                            {{ $letter->received_date?->format('d/m/Y') ?? '-' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-ink-muted">Pengirim</dt>
                        <dd class="mt-1 text-ink">{{ $letter->sender }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs text-ink-muted">Jenis Surat</dt>
                        <dd class="mt-1 text-ink">{{ $letter->category }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs text-ink-muted">Nama File Asli</dt>
                        <dd class="mt-1 text-ink">{{ $letter->original_name }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs text-ink-muted">Dicatat Oleh</dt>
                        <dd class="mt-1 text-ink">
                            {{ $letter->uploader?->name ?? '-' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-ink-muted">Akses</dt>
                        <dd class="mt-1">
                            <span class="incoming-badge inline-flex rounded-full px-2.5 py-1 text-xs font-medium
                                {{ $letter->is_public
                                    ? 'bg-green-100 text-green-800'
                                    : 'bg-amber-50 text-amber-700' }}">
                                {{ $letter->is_public ? 'Publik' : 'Privat' }}
                            </span>
                        </dd>
                    </div>
                </dl>

                <div class="mt-6 flex flex-wrap items-center gap-2">

                    <a href="{{ route('dokumen-aset.surat-masuk.download', $letter) }}"
                       class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep">
                        Unduh PDF Surat
                    </a>

                    @if (! $letter->isArchived())
                        @can('create', \Modules\DokumenAset\Models\IncomingLetter::class)
                            <a href="{{ route('dokumen-aset.surat-masuk.edit', $letter) }}"
                               class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft">
                                Ubah Dokumen
                            </a>
                        @endcan
                    @endif

                    @can('viewAny', \Modules\DokumenAset\Models\IncomingLetter::class)
                        <a href="{{ route('dokumen-aset.surat-masuk.index', [
                            'tab' => $letter->isArchived() ? 'arsip' : 'aktif',
                        ]) }}"
                           class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft">
                            Kembali
                        </a>
                    @endcan
                </div>
            </div>

            @can('updateStatus', $letter)
                <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">

                    @if ($letter->isArchived())

                        <h3 class="text-sm font-semibold text-ink">
                            Pulihkan Surat
                        </h3>

                        <p class="mt-2 text-sm text-ink-muted">
                            Surat akan kembali ke bagian Aktif dengan status
                            Tercatat dan dapat diedit kembali.
                        </p>

                        <form method="POST"
                              action="{{ route('dokumen-aset.surat-masuk.update-status', $letter) }}"
                              class="mt-4">

                            @csrf
                            @method('PATCH')

                            <input type="hidden" name="status" value="Tercatat">

                            <button type="submit"
                                    class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep">
                                Restore
                            </button>
                        </form>

                    @else

                        <h3 class="text-sm font-semibold text-ink">
                            Status Surat
                        </h3>

                        <p class="mt-2 text-sm text-ink-muted">
                            Status saat ini
                            <strong>{{ $letter->status }}</strong>.
                        </p>

                        <div class="mt-4 flex flex-wrap gap-2">

                            @if ($letter->status === \Modules\DokumenAset\Models\IncomingLetter::STATUS_TERCATAT)
                                <form method="POST"
                                      action="{{ route('dokumen-aset.surat-masuk.update-status', $letter) }}">

                                    @csrf
                                    @method('PATCH')

                                    <input type="hidden"
                                           name="status"
                                           value="Ditindaklanjuti">

                                    <button type="submit"
                                            class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep">
                                        Tandai Ditindaklanjuti
                                    </button>
                                </form>
                            @endif

                            <form method="POST"
                                  action="{{ route('dokumen-aset.surat-masuk.update-status', $letter) }}">

                                @csrf
                                @method('PATCH')

                                <input type="hidden"
                                       name="status"
                                       value="Diarsipkan">

                                <button type="submit"
                                        class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft">
                                    Arsipkan
                                </button>
                            </form>

                        </div>

                    @endif

                </div>
            @endcan

            @can('updateVisibility', $letter)
                <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">

                    <h3 class="text-sm font-semibold text-ink">
                        Akses Surat
                    </h3>

                    <p class="mt-2 text-sm text-ink-muted">
                        Saat ini surat bersifat
                        <strong>{{ $letter->is_public ? 'Publik' : 'Privat' }}</strong>.
                        {{ $letter->is_public
                            ? 'Semua pengguna yang login dapat melihat dan mengunduh surat ini.'
                            : 'Hanya pengguna dengan izin melihat surat masuk yang dapat mengaksesnya.' }}
                    </p>

                    <form method="POST"
                          action="{{ route('dokumen-aset.surat-masuk.update-visibility', $letter) }}"
                          class="mt-4"
                          @unless ($letter->is_public)
                              onsubmit="return confirm('Surat akan dapat dilihat dan diunduh semua pengguna yang login. Lanjutkan?')"
                          @endunless>

                        @csrf
                        @method('PATCH')

                        <input type="hidden"
                               name="is_public"
                               value="{{ $letter->is_public ? 0 : 1 }}">

                        <button type="submit"
                                class="px-4 py-2 text-sm font-medium rounded-xl {{ $letter->is_public
                                    ? 'text-ink border border-stone-line hover:bg-stone-soft'
                                    : 'bg-pine text-white hover:bg-pine-deep' }}">
                            {{ $letter->is_public ? 'Jadikan Privat' : 'Jadikan Publik' }}
                        </button>
                    </form>
                </div>
            @endcan

        </div>
    </div>
</x-app-layout>