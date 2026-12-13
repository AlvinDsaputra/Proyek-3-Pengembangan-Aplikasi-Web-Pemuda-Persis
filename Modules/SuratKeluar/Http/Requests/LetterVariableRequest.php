<?php

namespace Modules\SuratKeluar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\SuratKeluar\Models\LetterVariable;

class LetterVariableRequest extends FormRequest
{
    public function authorize(): bool
    {
        $variable = $this->route('variable');
        if (($this->isMethod('PUT') || $this->isMethod('PATCH')) && $variable) {
            return $this->user()?->can('update', $variable) ?? false;
        }

        return $this->user()?->can('create', LetterVariable::class) ?? false;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            // Key tidak bisa diubah setelah dibuat karena sudah dirujuk oleh file .docx
            'key'         => $isUpdate
                ? ['prohibited']
                : ['required', 'string', 'max:64', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('letter_variables', 'key')],
            'label'       => ['required', 'string', 'max:100'],
            'group'       => ['required', Rule::in(array_keys(LetterVariable::GROUPS))],
            'input_type'  => ['required', Rule::in(array_keys(LetterVariable::INPUT_TYPES))],
            'placeholder' => ['nullable', 'string', 'max:150'],
            'max_length'  => ['nullable', 'integer', 'min:1', 'max:2000'],
            'is_required' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'key'         => 'kode variabel',
            'label'       => 'label',
            'group'       => 'kelompok',
            'input_type'  => 'tipe input',
            'placeholder' => 'contoh isian',
            'max_length'  => 'batas karakter',
        ];
    }

    public function messages(): array
    {
        return [
            'key.regex'  => 'Kode variabel hanya boleh huruf kecil, angka, dan garis bawah, diawali huruf (contoh: nama_kegiatan).',
            'key.unique' => 'Kode variabel tersebut sudah terdaftar.',
        ];
    }
}
