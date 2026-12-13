<x-app-layout>
    <x-slot name="header">Master Surat</x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto">
            @include('surat-keluar.master._tabs')

            <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                <h2 class="text-lg font-semibold text-ink">Master Variabel Surat</h2>
                @can('create', \Modules\SuratKeluar\Models\LetterVariable::class)
                    <a href="{{ route('surat-keluar.master.variables.create') }}"
                       class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                        + Tambah Variabel
                    </a>
                @endcan
            </div>
            <p class="mb-4 text-sm text-ink-muted">
                Setiap placeholder <code class="font-mono bg-gray-100 px-1 rounded">&#123;&#123;kode&#125;&#125;</code> di file template .docx harus terdaftar di sini.
                Saat membuat draf, Sekretaris hanya melihat variabel yang dipanggil oleh template yang dipilih.
            </p>

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 text-sm rounded-xl">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 p-4 bg-red-100 text-red-800 text-sm rounded-xl">{{ session('error') }}</div>
            @endif

            <form method="GET" action="{{ route('surat-keluar.master.variables.index') }}" class="mb-4 flex flex-wrap gap-2">
                <select name="group" class="rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                    <option value="">-- Semua Kelompok --</option>
                    @foreach (\Modules\SuratKeluar\Models\LetterVariable::GROUPS as $value => $label)
                        <option value="{{ $value }}" {{ request('group') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari kode atau label variabel..."
                       class="w-full max-w-xs rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                <button type="submit" class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                    Filter
                </button>
                @if (request('search') || request('group'))
                    <a href="{{ route('surat-keluar.master.variables.index') }}"
                       class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                        Reset
                    </a>
                @endif
            </form>

            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Label</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelompok</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sumber Nilai</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Input</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dipakai</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($variables as $variable)
                                <tr class="hover:bg-alabaster/60">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-gray-900 whitespace-nowrap">&#123;&#123;{{ $variable->key }}&#125;&#125;</td>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $variable->label }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ \Modules\SuratKeluar\Models\LetterVariable::GROUPS[$variable->group] ?? $variable->group }}</td>
                                    <td class="px-6 py-4">
                                        @php
                                            $sourceClass = match ($variable->source) {
                                                'system' => 'bg-gray-100 text-gray-700',
                                                'form'   => 'bg-blue-100 text-blue-800',
                                                default  => 'bg-pine/10 text-pine',
                                            };
                                        @endphp
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full whitespace-nowrap {{ $sourceClass }}">
                                            {{ \Modules\SuratKeluar\Models\LetterVariable::SOURCES[$variable->source] ?? $variable->source }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 whitespace-nowrap">
                                        @if ($variable->isInput())
                                            {{ \Modules\SuratKeluar\Models\LetterVariable::INPUT_TYPES[$variable->input_type] ?? $variable->input_type }}
                                            @if ($variable->max_length)
                                                <span class="text-xs text-gray-400">· maks {{ $variable->max_length }}</span>
                                            @endif
                                            @unless ($variable->is_required)
                                                <span class="text-xs text-gray-400">· opsional</span>
                                            @endunless
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 whitespace-nowrap">{{ $variable->usageCount() }} template</td>
                                    <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                                        @can('update', $variable)
                                            <a href="{{ route('surat-keluar.master.variables.edit', $variable) }}"
                                               class="text-sm font-medium text-pine hover:text-pine-deep hover:underline">Edit</a>
                                        @endcan
                                        @if ($variable->isInput())
                                            @can('delete', $variable)
                                                <form method="POST" action="{{ route('surat-keluar.master.variables.destroy', $variable) }}" class="inline"
                                                      onsubmit="return confirm('Hapus variabel ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-800 hover:underline">Hapus</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-500">Belum ada variabel surat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $variables->links() }}</div>
        </div>
    </div>
</x-app-layout>
