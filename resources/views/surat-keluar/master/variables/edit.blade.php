<x-app-layout>
    <x-slot name="header">Edit Variabel Surat</x-slot>

    <div class="py-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">
                <form method="POST" action="{{ route('surat-keluar.master.variables.update', $variable) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @include('surat-keluar.master.variables._form', ['variable' => $variable])

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('surat-keluar.master.variables.index') }}"
                           class="px-4 py-2 bg-white border border-stone-line text-ink text-sm font-medium rounded-xl hover:bg-stone-soft transition-colors">
                            Batal
                        </a>
                        <button type="submit"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep transition-colors">
                            Perbarui
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
