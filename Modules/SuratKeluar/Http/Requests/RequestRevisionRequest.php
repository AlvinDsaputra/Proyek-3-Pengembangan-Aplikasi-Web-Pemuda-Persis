<?php

namespace Modules\SuratKeluar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Modules\SuratKeluar\Models\OutgoingLetter;

class RequestRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $letter = $this->route('letter');

        return $letter instanceof OutgoingLetter
            && Gate::allows('requestRevision', $letter);
    }

    public function rules(): array
    {
        return [
            'revision_note' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'revision_note.required' => 'Catatan revisi wajib diisi agar Sekretaris mengetahui bagian yang harus diperbaiki.',
            'revision_note.min'      => 'Catatan revisi minimal 5 karakter.',
            'revision_note.max'      => 'Catatan revisi maksimal 2000 karakter.',
        ];
    }
}
