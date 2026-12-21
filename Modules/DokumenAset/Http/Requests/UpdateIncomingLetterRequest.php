<?php

namespace Modules\DokumenAset\Http\Requests;

class UpdateIncomingLetterRequest extends StoreIncomingLetterRequest
{
    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'file' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ]);
    }
}