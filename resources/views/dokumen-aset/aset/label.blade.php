
<x-app-layout>
    <x-slot name="header">Label Aset</x-slot>

    <style>
        @media print {
            body * {
                visibility: hidden;
            }

            #label-area,
            #label-area * {
                visibility: visible;
            }

            #label-area {
                position: absolute;
                top: 0;
                left: 0;
            }
        }
    </style>

    <div class="py-4">
        <div class="max-w-md mx-auto space-y-4">

            {{-- Tombol navigasi dan cetak --}}
            <div class="flex flex-wrap items-center justify-between gap-2">

                <a href="{{ route('dokumen-aset.aset.show', $aset) }}"
                   class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                    Kembali
                </a>

                <button type="button"
                        onclick="window.print()"
                        class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                    Cetak
                </button>

            </div>

            {{-- Informasi akses QR --}}
            @if ($hostLokal)
                <div class="p-4 bg-ochre-bg text-ochre text-sm rounded-xl">
                    Halaman ini dibuka lewat alamat lokal, jadi QR di bawah hanya bisa dibuka dari laptop ini.
                    Agar bisa dipindai dari HP, buka aplikasi lewat alamat IP laptop
                    (contoh http://192.168.1.5:8000), lalu buka label ini lagi.
                </div>
            @endif

            {{-- Area label aset --}}
            <div id="label-area"
                 class="mx-auto w-72 rounded-xl border-2 border-ink bg-white p-4 text-center">

                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    {{ $orgName }}
                </p>

                {{-- Kode QR --}}
                <div id="label-qr" class="my-2 flex justify-center">
                    {!! $qrSvg !!}
                </div>

                <p class="font-mono text-lg font-bold text-ink">
                    {{ $aset->inventory_number }}
                </p>

                <p class="text-sm text-ink">
                    {{ $aset->name }}
                </p>

                <p class="text-xs text-ink-muted">
                    {{ $aset->type->name ?? '-' }}
                </p>

            </div>

            {{-- Informasi sumber QR --}}
            <div class="space-y-1 rounded-xl border border-stone-line bg-white p-4 text-xs text-ink-muted">

                <p class="font-semibold text-ink">
                    Sumber QR
                </p>

                <p>
                    Isi QR (alamat tujuan):
                    <span class="break-all font-mono text-ink">
                        {{ $qrUrl }}
                    </span>
                </p>

                <p>
                    Dibuat di server oleh pustaka
                    simplesoftwareio/simple-qrcode
                    {{ $qrLibVersion }}
                    (lisensi MIT), tanpa layanan daring.
                </p>

                <p>
                    Saat dipindai, pengguna membuka halaman detail aset
                    dan diminta login bila belum masuk.
                </p>

            </div>

        </div>
    </div>
</x-app-layout>
