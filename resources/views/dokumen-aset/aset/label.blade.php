<x-app-layout>
    <x-slot name="header">Label Aset</x-slot>

    <style>
        /* Margin nol menghilangkan header dan footer bawaan browser saat dicetak */
        @page { margin: 0; }

        @media print {
            html, body { height: 100%; overflow: hidden; background: #fff !important; }
            body * { visibility: hidden; }
            #label-area, #label-area * { visibility: visible; }

            /* Satu label di tengah kertas, hampir memenuhi lebar tapi tidak melebihi tinggi */
            #label-area {
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 90% !important;
                width: min(90%, 60vh) !important;
                margin: 0 !important;
                padding: 6mm !important;
                border-width: 1mm !important;
                break-inside: avoid;
            }

            #label-qr img { width: 100%; height: auto; }

            #label-area .label-org { font-size: 14pt !important; line-height: 1.2 !important; }
            #label-area .label-no { font-size: 30pt !important; line-height: 1.1 !important; margin-top: 5mm !important; }
            #label-area .label-name { font-size: 18pt !important; line-height: 1.25 !important; margin-top: 3mm !important; }
        }
    </style>

    <div class="py-4">
        <div class="max-w-md mx-auto space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('dokumen-aset.aset.show', $aset) }}"
                   class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                    Kembali
                </a>
                <button type="button" onclick="window.print()"
                        class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                    Cetak
                </button>
            </div>

            <div id="label-area" class="mx-auto w-72 rounded-xl border-2 border-ink bg-white p-4 text-center">
                <p class="label-org text-xs font-semibold uppercase tracking-wider text-ink-muted">{{ $orgName }}</p>

                <div id="label-qr" class="my-2 flex justify-center">
                    <img src="data:image/svg+xml;base64,{{ base64_encode((string) $qrSvg) }}"
                         alt="Kode QR aset {{ $aset->inventory_number }}">
                </div>

                <p class="label-no font-mono text-lg font-bold text-ink">{{ $aset->inventory_number }}</p>
                <p class="label-name mt-1 text-sm text-ink">{{ $aset->name }}</p>
            </div>
        </div>
    </div>
</x-app-layout>
