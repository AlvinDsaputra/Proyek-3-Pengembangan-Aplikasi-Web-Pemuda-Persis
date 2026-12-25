<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\DokumenAset\Models\Document;

class DocumentRequest extends FormRequest{
    public function authorize(): bool{
        return $this->user()?->hasPermission('dokumen.create') ?? false;
    }
    public function rules(): array{
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Document::TYPES)],
            'document_category_id' => ['required', 'exists:document_categories,id'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
    public function messages(): array{
        return [
            'title.required' => 'Judul dokumen wajib diisi.',
            'type.required' => 'Tipe dokumen wajib dipilih.',
            'type.in' => 'Tipe dokumen tidak valid.',
            'document_category_id.required' => 'Kategori dokumen wajib dipilih.',
            'document_category_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'file.required' => 'File dokumen wajib dipilih.',
            'file.mimes' => 'Format file harus PDF.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'file.uploaded' => 'File gagal diunggah. Pastikan ukuran file maksimal 10 MB.',
        ];
    }
}
