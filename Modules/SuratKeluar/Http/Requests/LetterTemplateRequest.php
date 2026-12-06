<?php

namespace Modules\SuratKeluar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SuratKeluar\Models\LetterTemplate;

class LetterTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LetterTemplate::class) ?? false;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'letter_type_id'  => ['required', 'exists:letter_types,id'],
            'name'            => ['required', 'string', 'max:150'],
            'default_subject' => ['nullable', 'string', 'max:255'],
            'template_file'   => [
                $isUpdate ? 'nullable' : 'required',
                'file',
                'mimes:docx',
                'max:10240', // 10 MB
            ],
            'is_active'       => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'letter_type_id.required'  => 'Jenis surat wajib dipilih.',
            'letter_type_id.exists'    => 'Jenis surat yang dipilih tidak valid.',
            'name.required'            => 'Nama template wajib diisi.',
            'template_file.required'   => 'File template (.docx) wajib diunggah.',
            'template_file.file'       => 'File tidak valid.',
            'template_file.mimes'      => 'File harus berformat .docx (Microsoft Word).',
            'template_file.max'        => 'Ukuran file maksimal 10 MB.',
        ];
    }
}
