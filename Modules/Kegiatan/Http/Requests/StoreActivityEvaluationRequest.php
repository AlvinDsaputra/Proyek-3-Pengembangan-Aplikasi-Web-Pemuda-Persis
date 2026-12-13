<?php

namespace Modules\Kegiatan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreActivityEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kegiatan-evaluate') ?? false;
    }

    public function rules(): array
    {
        return [
            'highlights'              => ['required', 'string', 'max:5000'],
            'organization_evaluation' => ['required', 'string', 'max:5000'],
            'participant_evaluation'  => ['required', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'highlights.required'              => 'Poin penting pelaksanaan kegiatan wajib diisi.',
            'organization_evaluation.required' => 'Narasi evaluasi penyelenggaraan wajib diisi.',
            'participant_evaluation.required'  => 'Narasi evaluasi kepesertaan wajib diisi.',
        ];
    }
}