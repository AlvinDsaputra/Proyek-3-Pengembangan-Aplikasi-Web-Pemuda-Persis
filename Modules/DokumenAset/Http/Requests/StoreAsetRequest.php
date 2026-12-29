<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Modules\DokumenAset\Models\Aset;

class StoreAsetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Aset::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->inventory_number)) {
            $this->merge(['inventory_number' => trim($this->inventory_number)]);
        }
    }

    public function rules(): array
    {
        return [
            'inventory_number' => ['required', 'string', 'max:50', $this->uniqueInventoryNumber()],
            'name' => ['required', 'string', 'max:150'],
            'asset_type_id' => ['required', 'integer', 'exists:asset_types,id'],
            'asset_condition_id' => ['required', 'integer', 'exists:asset_conditions,id'],
            'acquired_at' => [
                'required',
                'date',
                'before_or_equal:' . now('Asia/Jakarta')->toDateString(),
            ],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:9223372036854775807'],
            'acquisition_price' => ['nullable', 'integer', 'min:0', 'max:9223372036854775807'],
            'description' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    protected function uniqueInventoryNumber(): Unique
    {
        return Rule::unique('assets', 'inventory_number');
    }

    public function messages(): array
    {
        return [
            'inventory_number.required' => 'Nomor inventaris wajib diisi.',
            'inventory_number.unique' => 'Nomor inventaris tersebut sudah terdaftar. Nomor aset yang sudah diarsipkan tidak dapat dipakai lagi.',
            'name.required' => 'Nama aset wajib diisi.',
            'asset_type_id.required' => 'Jenis aset wajib dipilih.',
            'asset_type_id.exists' => 'Jenis aset tidak valid.',
            'asset_condition_id.required' => 'Kondisi aset wajib dipilih.',
            'asset_condition_id.exists' => 'Kondisi aset tidak valid.',
            'acquired_at.required' => 'Tanggal perolehan wajib diisi.',
            'acquired_at.before_or_equal' => 'Tanggal perolehan tidak boleh melebihi hari ini.',
            'quantity.integer' => 'Jumlah harus berupa angka bulat.',
            'quantity.min' => 'Jumlah tidak boleh negatif.',
            'acquisition_price.integer' => 'Harga perolehan harus berupa angka bulat dalam rupiah.',
            'acquisition_price.min' => 'Harga perolehan tidak boleh negatif.',
            'description.max' => 'Keterangan maksimal 1000 karakter.',
            'photo.image' => 'Gambar harus berupa file gambar.',
            'photo.mimes' => 'Gambar harus berformat JPG atau PNG.',
            'photo.max' => 'Ukuran gambar maksimal 2 MB.',
            'photo.uploaded' => 'Gambar gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ];
    }
}
