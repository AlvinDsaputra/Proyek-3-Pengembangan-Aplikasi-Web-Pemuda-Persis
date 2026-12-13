<?php

namespace Modules\Kegiatan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveActivityAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kegiatan-attendance') ?? false;
    }

    public function rules(): array
    {
        return [
            'attendances' => ['sometimes', 'array', 'max:200'],
            'attendances.*' => ['array:registration_id,status'],
            'attendances.*.registration_id' => ['required', 'integer', 'distinct'],
            'attendances.*.status' => ['required', Rule::in(['pending', 'present', 'absent'])],
            'exception_notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ];
    }
}

