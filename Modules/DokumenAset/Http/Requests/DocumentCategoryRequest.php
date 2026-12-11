<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentCategoryRequest extends FormRequest{
    public function authorize(): bool{
        return $this->user()?->hasPermission('dokumen.kategori.manage') ?? false;
    }
    public function rules(): array{
        $categoryId = $this->route('category')?->id;
        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('document_categories', 'name')->ignore($categoryId),
            ],
        ];
    }
    public function messages(): array{
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori tersebut sudah terdaftar.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
        ];
    }
}
