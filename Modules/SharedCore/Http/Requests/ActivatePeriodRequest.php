<?php

namespace Modules\SharedCore\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ActivatePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active !== false && ($this->user()?->hasPermission('shared.periods.manage') ?? false);
    }

    public function rules(): array
    {
        return [
            'new_ketua_id'              => ['nullable', 'integer', 'exists:users,id'],
            'deactivate_previous_ketua' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_ketua_id.exists' => 'Akun calon Ketua PD yang dipilih tidak ditemukan.',
        ];
    }
}
