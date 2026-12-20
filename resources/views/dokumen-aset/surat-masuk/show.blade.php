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
                        <dt class="text-xs text-ink-muted">Kategori</dt>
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
                </dl>

                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ route('dokumen-aset.surat-masuk.download', $letter) }}"
                       class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep">
                        Unduh PDF Surat
                    </a>

                    @can('create', \Modules\DokumenAset\Models\IncomingLetter::class)
                        <a href="{{ route('dokumen-aset.surat-masuk.edit', $letter) }}"
                           class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft">
                            Ubah Dokumen
                        </a>
                    @endcan

                    <a href="{{ route('dokumen-aset.surat-masuk.index') }}"
                       class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft">
                        Kembali
                    </a>
                </div>
            </div>

            @can('updateStatus', $letter)
                <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                    <h3 class="text-sm font-semibold text-ink">
                        Tandai Status Penyelesaian
                    </h3>

                    <form method="POST"
                          action="{{ route('dokumen-aset.surat-masuk.update-status', $letter) }}"
                          class="mt-3 flex flex-col gap-2 sm:flex-row">

                        @csrf
                        @method('PATCH')

                        <select name="status"
                                required
                                class="w-full rounded-xl border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine sm:w-64">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}"
                                        @selected($letter->status === $status)>
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep">
                            Simpan Status
                        </button>
                    </form>

                    <p class="mt-2 text-xs text-ink-muted">
                        Diarsipkan = selesai administratif.
                        Ditindaklanjuti = selesai substantif.
                    </p>

                    @error('status')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @endcan
        </div>
    </div>
</x-app-layout>