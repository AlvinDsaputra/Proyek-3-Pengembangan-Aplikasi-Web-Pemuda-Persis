<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\DokumenAset\Models\IncomingLetter;
use Modules\DokumenAset\Services\IncomingLetterRecapExcelService;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\OrganizationProfile;
use Symfony\Component\HttpFoundation\Response;

class IncomingLetterRecapController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('report', IncomingLetter::class);

        $filters = $this->filters($request);

        $letters = $this->query($filters)->get();

        $years = IncomingLetter::active()
            ->distinct()
            ->pluck('received_date')
            ->map(fn ($date) => Carbon::parse($date)->year)
            ->push(now('Asia/Jakarta')->year)
            ->when(
                ! empty($filters['year']),
                fn ($years) => $years->push((int) $filters['year'])
            )
            ->unique()
            ->sortDesc()
            ->values();

        return view('dokumen-aset.surat-masuk.rekap', [
            'letters' => $letters,
            'filters' => $filters,
            'years' => $years,
            'letterTypes' => LetterType::orderBy('id')->get(),
            'statuses' => IncomingLetter::STATUSES,
            'periods' => OrganizationalPeriod::orderByDesc('is_active')
                ->orderByDesc('start_date')
                ->get(),
        ]);
    }

    public function exportExcel(
        Request $request,
        IncomingLetterRecapExcelService $service
    ): Response {
        Gate::authorize('report', IncomingLetter::class);

        $filters = $this->filters($request);

        $file = $service->build([
            'letters' => $this->query($filters)->get(),
            'period' => $this->selectedPeriod($filters),
            'filterLabels' => $this->filterLabels($filters),
            'generatedAt' => now('Asia/Jakarta'),
            'orgName' => OrganizationProfile::first()?->name
                ?? 'PD Pemuda Persis Kabupaten Bandung',
        ]);

        return response($file['content'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$file['filename'].'"',
        ]);
    }

    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'period_id' => ['nullable', 'integer', 'exists:organizational_periods,id'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'letter_type_id' => ['nullable', 'integer', 'exists:letter_types,id'],
            'status' => ['nullable', Rule::in(IncomingLetter::STATUSES)],
        ]);

        return array_filter(
            $filters,
            fn ($value) => $value !== null && $value !== ''
        );
    }

    private function filterLabels(array $filters): array
    {
        $labels = [];

        if ($period = $this->selectedPeriod($filters)) {
            $labels['Periode'] = $period->name;
        }

        if (! empty($filters['year'])) {
            $labels['Tahun'] = (string) $filters['year'];
        }

        if (! empty($filters['date_from'])) {
            $labels['Dari Tanggal'] = Carbon::parse($filters['date_from'])->format('d/m/Y');
        }

        if (! empty($filters['date_to'])) {
            $labels['Sampai Tanggal'] = Carbon::parse($filters['date_to'])->format('d/m/Y');
        }

        if (! empty($filters['letter_type_id'])) {
            $labels['Jenis Surat'] = LetterType::find($filters['letter_type_id'])?->name ?? '-';
        }

        if (! empty($filters['status'])) {
            $labels['Status'] = $filters['status'];
        }

        return $labels;
    }

    private function selectedPeriod(array $filters): ?OrganizationalPeriod
    {
        return ! empty($filters['period_id'])
            ? OrganizationalPeriod::find((int) $filters['period_id'])
            : null;
    }

    private function query(array $filters): Builder
    {
        $period = $this->selectedPeriod($filters);

        return IncomingLetter::query()
            ->with('letterType')
        ->whereIn('status', IncomingLetter::STATUSES)
            ->when(
                $period !== null,
                fn (Builder $query) => $query
                    ->whereDate('received_date', '>=', $period->start_date->toDateString())
                    ->whereDate('received_date', '<=', $period->end_date->toDateString())
            )
            ->when(
                ! empty($filters['year']),
                fn (Builder $query) => $query->whereYear(
                    'received_date',
                    (int) $filters['year']
                )
            )
            ->when(
                ! empty($filters['date_from']),
                fn (Builder $query) => $query->whereDate(
                    'received_date',
                    '>=',
                    $filters['date_from']
                )
            )
            ->when(
                ! empty($filters['date_to']),
                fn (Builder $query) => $query->whereDate(
                    'received_date',
                    '<=',
                    $filters['date_to']
                )
            )
            ->when(
                ! empty($filters['letter_type_id']),
                fn (Builder $query) => $query->where('letter_type_id', $filters['letter_type_id'])
            )
            ->when(
                ! empty($filters['status']),
                fn (Builder $query) => $query->where(
                    'status',
                    $filters['status']
                )
            )
            ->orderBy('received_date')
            ->orderBy('id');
    }
}