<?php

namespace Modules\SuratKeluar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterVariable;

class LetterTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');
        if (($this->isMethod('PUT') || $this->isMethod('PATCH')) && $template) {
            return $this->user()?->can('update', $template) ?? false;
        }

        return $this->user()?->can('create', LetterTemplate::class) ?? false;
    }

    /** Nilai pilihan "Template Umum" pada dropdown jenis surat. */
    public const GENERAL = 'umum';

    public function isGeneral(): bool
    {
        return $this->input('letter_type_id') === self::GENERAL;
    }

    /** Jenis surat yang disimpan: null untuk template umum. */
    public function letterTypeId(): ?int
    {
        return $this->isGeneral() ? null : (int) $this->validated('letter_type_id');
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'letter_type_id'  => $this->isGeneral() ? ['exclude'] : ['required', 'exists:letter_types,id'],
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

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $file = $this->file('template_file');
                if (! $file || $validator->errors()->has('template_file')) {
                    return;
                }

                if (! LetterTemplate::isValidDocx($file->getRealPath())) {
                    $validator->errors()->add(
                        'template_file',
                        'File .docx tidak valid atau rusak. Pastikan file disimpan dengan format Microsoft Word (.docx).'
                    );

                    return;
                }

                $placeholders = LetterTemplate::extractPlaceholdersFromDocx($file->getRealPath());
                $unknown = array_diff($placeholders, LetterVariable::pluck('key')->all());

                if ($unknown) {
                    $list = implode(', ', array_map(fn ($p) => '{{'.$p.'}}', $unknown));
                    $validator->errors()->add(
                        'template_file',
                        "Placeholder berikut belum terdaftar di Master Variabel: {$list}. "
                        .'Periksa penulisannya di file .docx (huruf kecil, tanpa spasi) atau daftarkan dulu di Master Variabel.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'letter_type_id.required'  => 'Pilih jenis surat, atau pilih "Template Umum".',
            'letter_type_id.exists'    => 'Jenis surat yang dipilih tidak valid.',
            'name.required'            => 'Nama template wajib diisi.',
            'template_file.required'   => 'File template (.docx) wajib diunggah.',
            'template_file.file'       => 'File tidak valid.',
            'template_file.mimes'      => 'File harus berformat .docx (Microsoft Word).',
            'template_file.max'        => 'Ukuran file maksimal 10 MB.',
        ];
    }
}
