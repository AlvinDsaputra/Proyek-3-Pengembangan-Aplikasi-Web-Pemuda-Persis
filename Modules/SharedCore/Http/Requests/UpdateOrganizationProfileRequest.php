<?php

namespace Modules\SharedCore\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateOrganizationProfileRequest extends FormRequest
{
    private const PNG_MAGIC_BYTES = "\x89PNG\r\n\x1a\n";

    public function authorize(): bool
    {
        return $this->user()?->is_active !== false && ($this->user()?->hasPermission('shared.org-profile.edit') ?? false);
    }

    public function rules(): array
    {
        return [
            'org_name' => ['required', 'string', 'max:255'],
            'address'  => ['nullable', 'string', 'max:1000'],
            'phone'    => ['nullable', 'string', 'max:50'],
            'email'    => ['nullable', 'email', 'max:255'],
            'stamp'    => [
                'nullable',
                'file',
                'mimes:png',
                'mimetypes:image/png',
                'max:2048',
                'dimensions:min_width=80,min_height=80,max_width=3000,max_height=3000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'org_name.required' => 'Nama organisasi wajib diisi.',
            'email.email'       => 'Format email organisasi tidak valid.',
            'stamp.file'        => 'Berkas cap organisasi tidak valid.',
            'stamp.mimes'       => 'Format berkas cap harus PNG (.png).',
            'stamp.mimetypes'   => 'Berkas cap harus berupa gambar PNG yang valid.',
            'stamp.max'         => 'Ukuran berkas cap maksimal 2 MB.',
            'stamp.dimensions'  => 'Dimensi gambar cap minimal 80x80 px dan maksimal 3000x3000 px.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('stamp')) {
                    return;
                }

                $file = $this->file('stamp');
                if (! $file || ! $file->isValid()) {
                    return;
                }

                if (! $this->hasValidPngHeader($file->getRealPath() ?: $file->getPathname())) {
                    $validator->errors()->add(
                        'stamp',
                        'Isi berkas bukan gambar PNG asli. Gunakan gambar PNG berlatar transparan.'
                    );
                }
            },
        ];
    }

    private function hasValidPngHeader(string|false $path): bool
    {
        if (! is_string($path) || $path === '' || ! is_readable($path)) {
            return false;
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        try {
            $header = fread($handle, 8);
        } finally {
            fclose($handle);
        }

        return $header === self::PNG_MAGIC_BYTES;
    }
}
