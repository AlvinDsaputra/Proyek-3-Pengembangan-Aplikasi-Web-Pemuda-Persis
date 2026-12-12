<x-app-layout>
    <x-slot name="header">Master Surat</x-slot>

    <div class="py-4">
        <div class="max-w-6xl mx-auto">
            @include('surat-keluar.master._tabs')

            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h2 class="text-lg font-semibold text-ink">Daftar Template Surat</h2>
                @can('create', \Modules\SuratKeluar\Models\LetterTemplate::class)
                    <a href="{{ route('surat-keluar.master.templates.create') }}"
                       class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                        + Unggah Template
                    </a>
                @endcan
            </div>

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-800 text-sm rounded-xl">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 p-4 bg-red-100 text-red-800 text-sm rounded-xl">
                    {{ session('error') }}
                </div>
            @endif

            <form method="GET" action="{{ route('surat-keluar.master.templates.index') }}" class="mb-4 flex flex-wrap gap-2">
                <select name="letter_type_id" class="rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                    <option value="">-- Semua Jenis Surat --</option>
                    <option value="umum" {{ request('letter_type_id') === 'umum' ? 'selected' : '' }}>Template Umum</option>
                    @foreach ($letterTypes as $type)
                        <option value="{{ $type->id }}" {{ request('letter_type_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->code }} - {{ $type->name }}
                        </option>
                    @endforeach
                </select>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Cari nama atau perihal template..."
                       class="w-full max-w-xs rounded-xl border-stone-line bg-white text-sm text-ink shadow-sm focus:border-pine focus:ring-pine">
                <button type="submit" class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                    Filter
                </button>
                @if (request('search') || request('letter_type_id'))
                    <a href="{{ route('surat-keluar.master.templates.index') }}"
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
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jenis Surat</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Template</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">File</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Variabel</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($templates as $template)
                                <tr class="hover:bg-alabaster/60">
                                    <td class="px-6 py-4 font-mono font-semibold text-gray-900 whitespace-nowrap">
                                        @if ($template->isGeneral())
                                            <span class="inline-flex items-center rounded-full bg-pine/10 px-2.5 py-0.5 font-sans text-xs font-semibold text-pine">
                                                Template Umum
                                            </span>
                                        @else
                                            {{ $template->letterType->code ?? '-' }} – {{ $template->letterType->name ?? '-' }}
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 font-medium text-gray-900">{{ $template->name }}</td>
                                    <td class="px-6 py-4 text-gray-600 max-w-[180px]">
                                        <span class="truncate block text-xs" title="{{ $template->original_filename }}">
                                            {{ $template->original_filename }}
                                        </span>
                                        @can('view', $template)
                                            <a href="{{ route('surat-keluar.master.templates.download', $template) }}"
                                               class="text-xs text-pine hover:underline">Unduh</a>
                                        @endcan
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($template->variables && count($template->variables) > 0)
                                            <div class="flex flex-wrap gap-1">
                                                @foreach (array_slice($template->variables, 0, 3) as $var)
                                                    <span class="px-1.5 py-0.5 bg-pine/10 text-pine text-xs font-mono rounded">
                                                        {{ $var }}
                                                    </span>
                                                @endforeach
                                                @if (count($template->variables) > 3)
                                                    <span class="px-1.5 py-0.5 bg-gray-100 text-gray-500 text-xs rounded">
                                                        +{{ count($template->variables) - 3 }} lainnya
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        @if ($template->is_active)
                                            <span class="px-2 py-1 text-xs font-semibold bg-green-100 text-green-800 rounded-full">Aktif</span>
                                        @else
                                            <span class="px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-600 rounded-full">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-3 whitespace-nowrap">
                                        @can('update', $template)
                                            <a href="{{ route('surat-keluar.master.templates.edit', $template) }}"
                                               class="text-sm font-medium text-pine hover:text-pine-deep hover:underline">
                                                Edit
                                            </a>
                                        @endcan
                                        @can('delete', $template)
                                            <form method="POST" action="{{ route('surat-keluar.master.templates.destroy', $template) }}" class="inline"
                                                  onsubmit="return confirm('Hapus template surat ini? File .docx juga akan dihapus.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-800 hover:underline">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                        Belum ada template surat. Unggah file .docx untuk memulai.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $templates->links() }}</div>
        </div>
    </div>
</x-app-layout>
