<?php

namespace Modules\SharedCore\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DelegateAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active !== false && ($this->user()?->hasPermission('shared.users.edit') ?? false);
    }

    public function rules(): array
    {
        return [
            'target_user_id'           => ['required', 'integer', 'exists:users,id'],
            'deactivate_current_admin' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'target_user_id.required' => 'Pilih akun penerima pelimpahan akses Admin terlebih dahulu.',
            'target_user_id.exists'   => 'Akun penerima pelimpahan tidak ditemukan.',
        ];
    }
}
