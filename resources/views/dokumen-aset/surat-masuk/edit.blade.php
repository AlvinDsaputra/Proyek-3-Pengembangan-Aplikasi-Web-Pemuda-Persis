<x-app-layout>
    <x-slot name="header">Ubah Dokumen Surat Masuk</x-slot>

    <div class="py-4">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-6">

                <h2 class="mb-4 text-lg font-semibold text-ink">
                    Ubah Dokumen Surat Masuk
                </h2>

                <form method="POST"
                      action="{{ route('dokumen-aset.surat-masuk.update', $letter) }}"
                      enctype="multipart/form-data"
                      class="space-y-4">

                    @csrf
                    @method('PATCH')

                    @include('dokumen-aset.surat-masuk.partials.form-fields')

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('dokumen-aset.surat-masuk.show', $letter) }}"
                           class="px-4 py-2 text-sm font-medium text-ink rounded-xl border border-stone-line hover:bg-stone-soft">
                            Batal
                        </a>

                        <button type="submit"
                                class="px-4 py-2 bg-pine text-white text-sm font-medium rounded-xl hover:bg-pine-deep">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>