<?php

namespace Modules\SharedCore\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active !== false && ($this->user()?->hasPermission('shared.users.create') ?? false);
    }

    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'npa'          => ['nullable', 'string', 'max:50', 'unique:users,npa'],
            'asal_pc_code' => ['nullable', 'string', 'exists:provincial_branches,code'],
            'roles'        => ['required', 'array', 'min:1'],
            'roles.*'      => ['required', 'string', 'exists:roles,slug'],
            'password'     => ['required', 'confirmed', Password::defaults()],
            'is_active'    => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'       => 'Nama lengkap wajib diisi.',
            'email.required'      => 'Alamat email wajib diisi.',
            'email.email'         => 'Format alamat email tidak valid.',
            'email.unique'        => 'Alamat email sudah terdaftar pada akun lain.',
            'npa.unique'          => 'Nomor Pokok Anggota (NPA) sudah digunakan akun lain.',
            'asal_pc_code.exists' => 'Pimpinan Cabang yang dipilih tidak valid.',
            'roles.required'      => 'Pilih minimal satu peran untuk pengguna.',
            'roles.min'           => 'Pilih minimal satu peran untuk pengguna.',
            'password.required'   => 'Kata sandi wajib diisi.',
            'password.confirmed'  => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
