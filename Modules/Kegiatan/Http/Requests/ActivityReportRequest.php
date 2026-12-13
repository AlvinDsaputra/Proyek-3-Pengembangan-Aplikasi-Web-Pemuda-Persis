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

    public function rules(): array
    {
        $rules = ['branch_code' => ['nullable', 'string', Rule::exists('provincial_branches', 'code')]];
        $report = $this->route('report');

        if ($report !== 'rpt-03') {
            $rules['activity_id'] = ['nullable', 'integer', Rule::exists('activities', 'id')];
        }
        if ($report === 'rpt-01') {
            $rules['status'] = ['nullable', Rule::in(['registered', 'waitlisted', 'cancelled'])];
        } else {
            $rules['date_from'] = ['nullable', 'date_format:Y-m-d'];
            $rules['date_to'] = ['nullable', 'date_format:Y-m-d'];
            if ($this->filled('date_from')) {
                $rules['date_to'][] = 'after_or_equal:date_from';
            }
        }
        if ($report === 'rpt-02') {
            $rules['department_id'] = ['nullable', 'integer', Rule::exists('organizational_departments', 'id')];
        }
        if ($report === 'rpt-03') {
            $rules['member'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            '*.exists' => 'Pilihan :attribute tidak ditemukan.',
            'status.in' => 'Status pendaftaran tidak valid.',
            '*.date_format' => 'Tanggal harus menggunakan format YYYY-MM-DD.',
            'date_to.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ];
    }

    public function attributes(): array
    {
        return [
            'branch_code' => 'Asal PC', 'activity_id' => 'kegiatan',
            'department_id' => 'bidang', 'date_from' => 'tanggal awal', 'date_to' => 'tanggal akhir',
        ];
    }
}
