<?php

namespace Modules\SuratKeluar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterVariable;

class OutgoingLetterRequest extends FormRequest
{
    private ?Collection $templateFields = null;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'letter_type_id'              => ['required', 'integer', 'exists:letter_types,id'],
            'letter_template_id'          => [
                'nullable', 'integer', 'exists:letter_templates,id',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $template = LetterTemplate::find($value);
                    if ($template && ! $template->isUsableFor((int) $this->input('letter_type_id'))) {
                        $fail('Template yang dipilih bukan untuk jenis surat ini.');
                    }
                },
            ],
            'letter_destination_code_id'  => ['nullable', 'integer', 'exists:letter_destination_codes,id'],
            'letter_date'                 => ['required', 'date'],
            'subject'                     => ['required', 'string', 'max:255'],
            'recipient_name'              => ['required', 'string', 'max:255'],
            'attachment'                  => ['nullable', 'string', 'max:100'],
            'body'                        => [$this->filled('letter_template_id') ? 'nullable' : 'required', 'string'],
            'variables_data'              => ['nullable', 'array'],
        ];

        foreach ($this->templateFields() as $field) {
            $fieldRules = [$field->is_required ? 'required' : 'nullable', 'string'];

            if ($field->max_length) {
                $fieldRules[] = 'max:'.$field->max_length;
            }
            if ($field->input_type === 'date') {
                $fieldRules[] = 'date_format:Y-m-d';
            }

            $rules['variables_data.'.$field->key] = $fieldRules;
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attributes = [
            'letter_type_id'             => 'jenis surat',
            'letter_template_id'         => 'template surat',
            'letter_destination_code_id' => 'kode tujuan',
            'letter_date'                => 'tanggal surat',
            'subject'                    => 'perihal',
            'recipient_name'             => 'nama penerima',
            'attachment'                 => 'lampiran',
            'body'                       => 'isi surat',
        ];

        foreach ($this->templateFields() as $field) {
            $attributes['variables_data.'.$field->key] = strtolower($field->label);
        }

        return $attributes;
    }

    /** @return Collection<int, LetterVariable> */
    public function templateFields(): Collection
    {
        if ($this->templateFields === null) {
            $template = $this->filled('letter_template_id')
                ? LetterTemplate::find($this->input('letter_template_id'))
                : null;

            $this->templateFields = $template?->inputVariableDefinitions() ?? collect();
        }

        return $this->templateFields;
    }

    /** Hanya variabel isian template; variabel sistem tidak boleh ditimpa dari request. */
    public function templateInput(): array
    {
        $allowed = $this->templateFields()->pluck('key')->all();

        return array_intersect_key(
            $this->validated('variables_data') ?? [],
            array_flip($allowed)
        );
    }
}
