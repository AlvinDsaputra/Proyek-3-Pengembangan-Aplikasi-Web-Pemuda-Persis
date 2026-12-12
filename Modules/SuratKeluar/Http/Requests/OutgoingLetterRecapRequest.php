<?php

namespace Modules\SuratKeluar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Modules\SuratKeluar\Services\OutgoingLetterRecapService;

class OutgoingLetterRecapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('surat-recap');
    }

    public function rules(): array
    {
        return [
            'period_id'      => ['nullable', 'integer', 'exists:organizational_periods,id'],
            'month'          => ['nullable', 'integer', 'between:1,12'],
            'year'           => ['nullable', 'integer', 'between:2000,2100'],
            'letter_type_id' => ['nullable', 'integer', 'exists:letter_types,id'],
            'status'         => ['nullable', 'string', Rule::in(array_keys(OutgoingLetterRecapService::STATUS_LABELS))],
            'search'         => ['nullable', 'string', 'max:150'],
        ];
    }
}
