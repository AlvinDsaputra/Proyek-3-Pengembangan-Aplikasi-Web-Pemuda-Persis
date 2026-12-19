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

        return view('dokumen-aset.surat-masuk.rekap', [
            'letters' => $letters,
            'summaryByCategory' => $this->categorySummary($filters),
            'totalLetters' => $letters->count(),
            'filterLabels' => $this->filterLabels($filters),
            'filters' => $filters,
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
            'generatedAt' => now()->timezone('Asia/Jakarta'),
            'orgName' => OrganizationProfile::first()?->name
                ?? 'PD Pemuda Persis Kabupaten Bandung',
        ]);

        return response($file['content'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'
                .$file['filename'].'"',
        ]);
    }

    private function categorySummary(array $filters)
    {
        return $this->query(array_diff_key($filters, ['category' => true]))
            ->reorder()
            ->select('category')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->sortKeys();
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'category' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(IncomingLetter::STATUSES)],
        ]);

        return array_filter(
            $data,
            fn ($value) => $value !== null && $value !== ''
        );
    }

    private function filterLabels(array $filters): array
    {
        $labels = [];

        if (isset($filters['date_from'])) {
            $labels['Dari'] = Carbon::parse(
                $filters['date_from']
            )->format('d/m/Y');
        }

        if (isset($filters['date_to'])) {
            $labels['Sampai'] = Carbon::parse(
                $filters['date_to']
            )->format('d/m/Y');
        }

        if (isset($filters['category'])) {
            $labels['Kategori'] = $filters['category'];
        }

        if (isset($filters['status'])) {
            $labels['Status'] = $filters['status'];
        }

        return $labels;
    }

    private function query(array $filters): Builder
    {
        return IncomingLetter::active()
            ->when(
                isset($filters['date_from']),
                fn ($q) => $q->whereDate(
                    'received_date',
                    '>=',
                    $filters['date_from']
                )
            )
            ->when(
                isset($filters['date_to']),
                fn ($q) => $q->whereDate(
                    'received_date',
                    '<=',
                    $filters['date_to']
                )
            )
            ->when(
                isset($filters['category']),
                fn ($q) => $q->where('category', $filters['category'])
            )
            ->when(
                isset($filters['status']),
                fn ($q) => $q->where('status', $filters['status'])
            )
            ->orderBy('received_date')
            ->orderBy('id');
    }
}