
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

            <div id="label-area"
                 class="mx-auto w-72 rounded-xl border-2 border-ink bg-white p-4 text-center">

                <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    {{ config('app.name') }}
                </p>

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

            <p class="text-center text-xs text-ink-muted">
                Pindai kode QR untuk membuka detail aset (perlu login).
            </p>
        </div>
    </div>
</x-app-layout>
