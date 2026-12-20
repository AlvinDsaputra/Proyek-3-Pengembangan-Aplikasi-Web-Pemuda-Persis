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
            'letter_number' => ['required', 'string', 'max:100'],
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'sender' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'letter_number' => 'nomor surat',
            'received_date' => 'tanggal diterima',
            'sender' => 'pengirim',
            'subject' => 'perihal',
            'category' => 'kategori',
            'file' => 'file surat',
        ];
    }
}