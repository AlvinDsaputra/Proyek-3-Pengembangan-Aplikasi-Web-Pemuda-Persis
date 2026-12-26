<?php

namespace Modules\Kegiatan\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ActivityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('kegiatan-report', $this->route('report'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['date_from', 'date_to'] as $field) {
            $value = $this->input($field);
            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            $trimmed = trim($value);
            if (! preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $trimmed)) {
                continue;
            }

            $date = \DateTimeImmutable::createFromFormat('!j/n/Y', $trimmed);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                $this->merge([$field => $date->format('Y-m-d')]);
            }
        }
    }

    public function rules(): array
    {
        $rules = [
            'branch_code' => ['nullable', 'string', Rule::exists('provincial_branches', 'code')],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ];
        $report = $this->route('report');

        if ($this->filled('date_from')) {
            $rules['date_to'][] = 'after_or_equal:date_from';
        }
        if ($report !== 'rpt-03') {
            $rules['activity_id'] = ['nullable', 'integer', Rule::exists('activities', 'id')];
        }
        if ($report === 'rpt-01') {
            $rules['status'] = ['nullable', Rule::in(['registered', 'waitlisted', 'cancelled'])];
        }
        if ($report === 'rpt-02') {
            $rules['department_id'] = ['nullable', 'integer', Rule::exists('organizational_departments', 'id')];
        }
        if ($report === 'rpt-03') {
            $rules['member'] = ['nullable', 'string', 'max:255'];
            $rules['member_id'] = ['nullable', 'integer', Rule::exists('users', 'id')];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            '*.exists' => 'Pilihan :attribute tidak ditemukan.',
            'status.in' => 'Status pendaftaran tidak valid.',
            '*.date_format' => 'Tanggal harus menggunakan format dd/mm/yyyy.',
            'date_to.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ];
    }

    public function attributes(): array
    {
        return [
            'branch_code' => 'Asal PC', 'activity_id' => 'kegiatan',
            'department_id' => 'bidang', 'date_from' => 'tanggal awal', 'date_to' => 'tanggal akhir',
            'member' => 'nama anggota atau NPA', 'member_id' => 'anggota',
        ];
    }
}
