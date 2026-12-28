<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('name') && is_string($this->input('name'))) {
            $merged['name'] = trim($this->input('name'));
        }

        if ($this->has('email') && is_string($this->input('email'))) {
            $merged['email'] = trim($this->input('email'));
        }

        if ($this->has('npa')) {
            $npa = is_string($this->input('npa')) ? trim($this->input('npa')) : $this->input('npa');
            $merged['npa'] = $npa === '' ? null : $npa;
        }

        if ($this->has('asal_pc_code')) {
            $branchCode = is_string($this->input('asal_pc_code'))
                ? trim($this->input('asal_pc_code'))
                : $this->input('asal_pc_code');
            $merged['asal_pc_code'] = $branchCode === '' ? null : $branchCode;
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $isMemberOnly = $user->isMemberOnly();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'npa' => [
                'sometimes',
                $isMemberOnly ? 'required' : 'nullable',
                'string',
                'max:50',
                Rule::unique(User::class, 'npa')->ignore($user->id),
            ],
            'asal_pc_code' => [
                'sometimes',
                $isMemberOnly ? 'required' : 'nullable',
                'string',
                'max:20',
                Rule::exists('provincial_branches', 'code'),
            ],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.lowercase' => 'Alamat email harus menggunakan huruf kecil.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'npa.required' => 'Nomor Pokok Anggota (NPA) wajib diisi untuk akun anggota.',
            'npa.max' => 'NPA maksimal 50 karakter.',
            'npa.unique' => 'NPA tersebut sudah terdaftar pada akun lain.',
            'asal_pc_code.required' => 'Asal Pimpinan Cabang (PC) wajib dipilih untuk akun anggota.',
            'asal_pc_code.exists' => 'Pimpinan Cabang yang dipilih tidak ditemukan.',
            'photo.file' => 'Berkas foto profil tidak valid.',
            'photo.image' => 'Foto profil harus berupa file gambar.',
            'photo.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('photo')) {
                    return;
                }

                $file = $this->file('photo');

                if (! $file || ! $file->isValid()) {
                    return;
                }

                $realPath = $file->getRealPath() ?: $file->getPathname();
                $imageInfo = is_string($realPath) && $realPath !== '' ? @getimagesize($realPath) : false;

                if ($imageInfo === false) {
                    $validator->errors()->add(
                        'photo',
                        'Isi berkas bukan gambar asli yang valid. Gunakan foto berformat JPG, PNG, atau WebP.'
                    );

                    return;
                }

                [$width, $height, $imageType] = $imageInfo;

                if (! in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                    $validator->errors()->add(
                        'photo',
                        'Format gambar tidak didukung. Gunakan foto asli berformat JPG, PNG, atau WebP.'
                    );

                    return;
                }

                if ($width < 80 || $height < 80 || $width > 4096 || $height > 4096) {
                    $validator->errors()->add(
                        'photo',
                        'Dimensi foto profil harus antara 80 x 80 hingga 4096 x 4096 piksel.'
                    );
                }
            },
        ];
    }
}
