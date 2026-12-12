<?php

namespace Modules\Kegiatan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelActivityRequest extends FormRequest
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
            'cancellation_reason' => ['required', 'string', 'max:5000'],
        ];
    }
}
