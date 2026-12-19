<?php

namespace Modules\Kegiatan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Kegiatan\Models\Activity;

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
            'contact_person' => ['nullable', 'string', 'max:255'],
            'quota' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:10000'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_poster' => ['nullable', 'boolean'],
            'sessions' => ['required', 'array', 'min:1'],
            'sessions.*.id' => ['nullable', 'integer'],
            'sessions.*.name' => ['required', 'string', 'max:255'],
            'sessions.*.start_datetime' => ['required', 'date'],
            'sessions.*.end_datetime' => ['nullable', 'date', 'after:sessions.*.start_datetime'],
            'sessions.*.mode' => ['required', Rule::in(['offline', 'online'])],
            'sessions.*.location' => ['nullable', 'required_if:sessions.*.mode,offline', 'string', 'max:255'],
            'sessions.*.meeting_url' => ['nullable', 'required_if:sessions.*.mode,online', 'url:http,https', 'max:2048'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $activity = $this->route('activity');

            if (! $activity instanceof Activity) {
                return;
            }

            $sessionIds = $activity->sessions()->pluck('id')->map(fn ($id): int => (int) $id)->all();

            foreach ((array) $this->input('sessions', []) as $index => $session) {
                if (! is_array($session)) {
                    continue;
                }

                $id = $session['id'] ?? null;

                if ($id !== null && $id !== '' && ! in_array((int) $id, $sessionIds, true)) {
                    $validator->errors()->add(
                        "sessions.{$index}.id",
                        'Sesi yang dipilih bukan bagian dari kegiatan ini.',
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sessions.required' => 'Minimal satu sesi kegiatan wajib diisi.',
            'sessions.min' => 'Minimal satu sesi kegiatan wajib diisi.',
            'sessions.*.name.required' => 'Nama sesi wajib diisi.',
            'sessions.*.start_datetime.required' => 'Waktu mulai sesi wajib diisi.',
            'sessions.*.start_datetime.date' => 'Waktu mulai sesi tidak valid.',
            'sessions.*.end_datetime.date' => 'Waktu selesai sesi tidak valid.',
            'sessions.*.end_datetime.after' => 'Waktu selesai sesi harus setelah waktu mulai.',
            'sessions.*.mode.required' => 'Mode pelaksanaan sesi wajib dipilih.',
            'sessions.*.location.required_if' => 'Lokasi wajib diisi untuk sesi offline.',
            'sessions.*.meeting_url.required_if' => 'Tautan meeting wajib diisi untuk sesi online.',
            'sessions.*.meeting_url.url' => 'Tautan meeting harus berupa URL http atau https yang valid.',
        ];
    }
}
