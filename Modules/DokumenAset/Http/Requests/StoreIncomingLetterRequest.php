<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIncomingLetterRequest extends FormRequest
{
    
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'letter_number'        => ['required', 'string', 'max:100'],
            'sender'               => ['required', 'string', 'max:150'],
            'subject'              => ['required', 'string', 'max:255'],
            'document_category_id' => ['required', 'integer', 'exists:document_categories,id'],
            'file'                 => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'letter_number'        => 'nomor surat',
            'sender'               => 'pengirim',
            'subject'              => 'perihal',
            'document_category_id' => 'kategori',
            'file'                 => 'file surat',
        ];
    }
}