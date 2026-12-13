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
            'acquired_at' => ['required', 'date', 'before_or_equal:today'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:9223372036854775807'],
            'description' => ['nullable', 'string', 'max:1000'],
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
            'inventory_number.unique' => 'Nomor inventaris tersebut sudah terdaftar.',
            'name.required' => 'Nama aset wajib diisi.',
            'asset_type_id.required' => 'Jenis aset wajib dipilih.',
            'asset_type_id.exists' => 'Jenis aset tidak valid.',
            'asset_condition_id.required' => 'Kondisi aset wajib dipilih.',
            'asset_condition_id.exists' => 'Kondisi aset tidak valid.',
            'acquired_at.required' => 'Tanggal perolehan wajib diisi.',
            'acquired_at.before_or_equal' => 'Tanggal perolehan tidak boleh melebihi hari ini.',
            'quantity.integer' => 'Jumlah harus berupa angka bulat.',
            'quantity.min' => 'Jumlah tidak boleh negatif.',
            'description.max' => 'Keterangan maksimal 1000 karakter.',
        ];
    }
}
