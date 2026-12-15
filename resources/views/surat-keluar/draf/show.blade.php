<x-app-layout>
    <x-slot name="header">Detail Surat Keluar</x-slot>

    <div class="py-4">
        <div class="max-w-4xl mx-auto space-y-4">

            @if (session('success'))
                <div class="p-4 bg-green-100 text-green-800 text-sm rounded-xl">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-red-50 border border-red-200 text-red-700 text-sm rounded-xl">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Header card --}}
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs text-gray-500 font-medium uppercase mb-1">Nomor Surat</p>
                        <p class="text-lg font-bold font-mono text-ink">
                            {{ $letter->letter_number ?? '-' }}
                        </p>
                    </div>
                    @php
                        $colorMap = [
                            'draft'            => 'bg-gray-100 text-gray-700',
                            'pending_approval' => 'bg-yellow-100 text-yellow-800',
                            'revision_needed'  => 'bg-red-100 text-red-700',
                            'approved'         => 'bg-green-100 text-green-800',
                            'final'            => 'bg-blue-100 text-blue-800',
                        ];
                        $cls = $colorMap[$letter->status] ?? 'bg-gray-100 text-gray-700';
                    @endphp
                    <span class="px-3 py-1.5 text-sm font-semibold {{ $cls }} rounded-full">
                        {{ $letter->status_label }}
                    </span>
                </div>

                @if ($letter->revision_note && $letter->status === 'revision_needed')
                    <div class="mt-4 p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700">
                        <p class="font-semibold mb-1">Catatan Revisi:</p>
                        <p>{{ $letter->revision_note }}</p>
                    </div>
                @endif
            </div>

            {{-- Detail surat --}}
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <h3 class="text-sm font-semibold text-ink mb-4">Informasi Surat</h3>

                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-medium text-gray-500 uppercase">Jenis Surat</dt>
                        <dd class="mt-0.5 text-ink font-medium">{{ $letter->letterType->code }} – {{ $letter->letterType->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500 uppercase">Template</dt>
                        <dd class="mt-0.5 text-ink">{{ $letter->letterTemplate->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500 uppercase">Tanggal Surat</dt>
                        <dd class="mt-0.5 text-ink">{{ $letter->letter_date->translatedFormat('d F Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500 uppercase">Dibuat Oleh</dt>
                        <dd class="mt-0.5 text-ink">{{ $letter->createdBy->name }}</dd>
                    </div>
                    <div class="md:col-span-2">
                        <dt class="text-xs font-medium text-gray-500 uppercase">Perihal</dt>
                        <dd class="mt-0.5 text-ink font-medium">{{ $letter->subject }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500 uppercase">Kepada</dt>
                        <dd class="mt-0.5 text-ink">{{ $letter->recipient_name }}</dd>
                    </div>
                    @if ($letter->recipient_address)
                    <div>
                        <dt class="text-xs font-medium text-gray-500 uppercase">Alamat</dt>
                        <dd class="mt-0.5 text-ink">{{ $letter->recipient_address }}</dd>
                    </div>
                    @endif
                    @if ($letter->attachment && $letter->attachment !== '-')
                    <div>
                        <dt class="text-xs font-medium text-gray-500 uppercase">Lampiran</dt>
                        <dd class="mt-0.5 text-ink">{{ $letter->attachment }}</dd>
                    </div>
                    @endif
                </dl>
            </div>

            {{-- Variabel Template --}}
            @if ($letter->variables_data && count($letter->variables_data) > 0)
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <h3 class="text-sm font-semibold text-ink mb-3">Variabel Surat</h3>
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                    @foreach ($letter->variables_data as $key => $val)
                    @php $def = $variableDefs[$key] ?? null; @endphp
                    <div @class(['min-w-0', 'md:col-span-2' => $def?->input_type === 'textarea'])>
                        <dt class="text-xs text-gray-500">
                            {{ $def?->label ?? str_replace('_', ' ', $key) }}
                            <span class="font-mono text-gray-400">&#123;&#123;{{ $key }}&#125;&#125;</span>
                        </dt>
                        <dd class="mt-0.5 text-ink whitespace-pre-line" style="overflow-wrap: anywhere; word-break: break-word;">{{ ($def ? $def->displayValue($val) : $val) ?: '—' }}</dd>
                    </div>
                    @endforeach
                </dl>
            </div>
            @endif

            {{-- Isi Surat (hanya untuk surat tanpa template) --}}
            @if (filled($letter->body))
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <h3 class="text-sm font-semibold text-ink mb-3">Isi Surat</h3>
                <div class="text-sm text-ink whitespace-pre-wrap font-serif leading-relaxed bg-alabaster/50 p-4 rounded-xl border border-stone-line">{{ $letter->body }}</div>
            </div>
            @endif

            {{-- Panel Pratinjau Surat (Sekretaris & Ketua PD — DEV-09) --}}
            @if ($previewHtml ?? null)
                @include('surat-keluar.draf._preview-panel', ['live' => false, 'initialHtml' => $previewHtml])
            @endif

            {{-- Action buttons --}}
            <div class="flex flex-wrap gap-2 justify-end">
                <a href="{{ route('surat-keluar.draf.index') }}"
                   class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                    &larr; Kembali
                </a>

                @can('downloadPdf', $letter)
                    @if ($letter->isApprovedOrFinal())
                        @if ($letter->letter_template_id)
                            <a href="{{ route('surat-keluar.draf.docx', $letter) }}"
                               class="px-4 py-2 bg-white border border-pine text-pine text-sm font-medium rounded-xl hover:bg-pine/5 transition-colors">
                                Unduh DOCX
                            </a>
                        @endif
                        <a href="{{ route('surat-keluar.draf.pdf', $letter) }}"
                           class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Unduh PDF
                        </a>
                    @endif
                @endcan

                @can('update', $letter)
                    <a href="{{ route('surat-keluar.draf.edit', $letter) }}"
                       class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                        Edit
                    </a>
                @endcan

                @can('submit', $letter)
                    <form method="POST" action="{{ route('surat-keluar.draf.submit', $letter) }}"
                          onsubmit="return confirm('Ajukan surat ini untuk persetujuan Ketua?')">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Ajukan ke Ketua
                        </button>
                    </form>
                @endcan

                @can('delete', $letter)
                    <form method="POST" action="{{ route('surat-keluar.draf.destroy', $letter) }}"
                          onsubmit="return confirm('Hapus draf surat ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-xl hover:bg-red-700 transition-colors">
                            Hapus
                        </button>
                    </form>
                @endcan
            </div>

        </div>
    </div>
</x-app-layout>
