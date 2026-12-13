<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIncomingLetterRequest extends FormRequest
{
<<<<<<< HEAD
=======
    
>>>>>>> 31aa2082266acf6837d1286f7360374e0481a67d
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
<<<<<<< HEAD
            'letter_number' => ['required', 'string', 'max:100'],
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'sender'        => ['required', 'string', 'max:150'],
            'subject'       => ['required', 'string', 'max:255'],
            'category'      => ['required', 'string', 'max:100'],
            'file'          => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
=======
            'letter_number'        => ['required', 'string', 'max:100'],
            'sender'               => ['required', 'string', 'max:150'],
            'subject'              => ['required', 'string', 'max:255'],
            'document_category_id' => ['required', 'integer', 'exists:document_categories,id'],
            'file'                 => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
>>>>>>> 31aa2082266acf6837d1286f7360374e0481a67d
        ];
    }

    public function attributes(): array
    {
        return [
<<<<<<< HEAD
            'letter_number' => 'no. surat',
            'received_date' => 'tanggal',
            'sender'        => 'pengirim',
            'subject'       => 'perihal',
            'category'      => 'kategori',
            'file'          => 'file surat',
=======
            'letter_number'        => 'nomor surat',
            'sender'               => 'pengirim',
            'subject'              => 'perihal',
            'document_category_id' => 'kategori',
            'file'                 => 'file surat',
>>>>>>> 31aa2082266acf6837d1286f7360374e0481a67d
        ];
    }
}