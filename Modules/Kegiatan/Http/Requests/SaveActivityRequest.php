<?php

namespace Modules\Kegiatan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kegiatan-manage') ?? false;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:organizational_departments,id'],
            'name' => ['required', 'string', 'max:255'],
            'speaker_name' => ['nullable', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['nullable', 'date', 'after:start_datetime'],
            'quota' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
