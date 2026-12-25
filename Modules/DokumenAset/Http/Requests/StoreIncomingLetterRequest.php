<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncomingLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('letter_number'))) {
            $this->merge([
                'letter_number' => preg_replace('/\s+/', ' ', trim($this->input('letter_number'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'letter_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('incoming_letters', 'letter_number')
                    ->ignore($this->route('incomingLetter')),
            ],
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'sender' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'letter_type_id' => ['required', 'integer', 'exists:letter_types,id'],
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'letter_number.unique' => 'Nomor surat ini sudah pernah dicatat.',
        ];
    }

    public function attributes(): array
    {
        return [
            'letter_number' => 'nomor surat',
            'received_date' => 'tanggal diterima',
            'sender' => 'pengirim',
            'subject' => 'perihal',
            'letter_type_id' => 'jenis surat',
            'file' => 'file surat',
        ];
    }
}