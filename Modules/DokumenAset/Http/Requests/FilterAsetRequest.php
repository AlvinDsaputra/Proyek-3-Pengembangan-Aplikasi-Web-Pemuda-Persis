<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\DokumenAset\Models\Aset;

class FilterAsetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Aset::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date', 'after_or_equal:tanggal_dari'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_dari.date' => 'Tanggal awal tidak valid.',
            'tanggal_sampai.date' => 'Tanggal akhir tidak valid.',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }

    /**
     * Nilai filter yang dipakai daftar aset dan rekap Excel.
     *
     * @return array<string, mixed>
     */
    public function filterValues(): array
    {
        return $this->only([
            'search',
            'asset_type_id',
            'asset_condition_id',
            'status',
            'tanggal_dari',
            'tanggal_sampai',
        ]);
    }
}
