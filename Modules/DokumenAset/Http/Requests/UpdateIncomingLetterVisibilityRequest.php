<?php

namespace Modules\DokumenAset\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateIncomingLetterVisibilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_public' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'is_public' => 'akses surat',
        ];
    }
}