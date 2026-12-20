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
            'categories' => IncomingLetter::categoryOptions(),
            'statuses' => IncomingLetter::STATUSES,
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
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'category' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(IncomingLetter::STATUSES)],
        ]);

        if (! $request->has('year')) {
            $filters['year'] = now('Asia/Jakarta')->year;
        }

        return array_filter(
            $filters,
            fn ($value) => $value !== null && $value !== ''
        );
    }

    private function filterLabels(array $filters): array
    {
        $labels = [];

        if (! empty($filters['year'])) {
            $labels['Tahun'] = (string) $filters['year'];
        }

        if (! empty($filters['category'])) {
            $labels['Jenis Surat'] = $filters['category'];
        }

        if (! empty($filters['status'])) {
            $labels['Status'] = $filters['status'];
        }

        return $labels;
    }

    private function query(array $filters): Builder
    {
        return IncomingLetter::query()
        ->whereIn('status', IncomingLetter::STATUSES)
            ->when(
                ! empty($filters['year']),
                fn (Builder $query) => $query->whereYear(
                    'received_date',
                    (int) $filters['year']
                )
            )
            ->when(
                ! empty($filters['category']),
                fn (Builder $query) => $query->where(
                    'category',
                    $filters['category']
                )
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