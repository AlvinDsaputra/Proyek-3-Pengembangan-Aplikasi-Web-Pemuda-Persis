<?php

namespace Modules\SuratKeluar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Modules\SuratKeluar\Models\LetterApprovalLog;

class LetterApprovalLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('surat-approval-log');
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
            'action'    => ['nullable', 'string', Rule::in(array_keys(LetterApprovalLog::ACTION_LABELS))],
            'search'    => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_to.after_or_equal' => 'Tanggal akhir harus sama atau lebih lambat dari tanggal awal.',
        ];
    }
}
