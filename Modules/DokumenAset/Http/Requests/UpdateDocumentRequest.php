<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\DokumenAset\Models\Document;

class UpdateDocumentRequest extends FormRequest{
    public function authorize(): bool {
        return $this->user()->can('update', $this->route('document'));
    }
    public function rules(): array {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Document::TYPES)],
            'document_category_id' => ['required', 'exists:document_categories,id'],
        ];
    }
    public function messages(): array {
        return [
            'title.required' => 'Judul dokumen wajib diisi.',
            'title.max' => 'Judul dokumen maksimal 255 karakter.',
            'type.required' => 'Tipe dokumen wajib dipilih.',
            'type.in' => 'Tipe dokumen tidak valid.',
            'document_category_id.required' => 'Kategori wajib dipilih.',
            'document_category_id.exists' => 'Kategori tidak ditemukan.',
        ];
    }
}
