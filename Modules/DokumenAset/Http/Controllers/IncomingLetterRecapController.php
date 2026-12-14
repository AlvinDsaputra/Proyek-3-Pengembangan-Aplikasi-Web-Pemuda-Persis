<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\DokumenAset\Models\IncomingLetter;
use Symfony\Component\HttpFoundation\Response;

class IncomingLetterRecapController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('report', IncomingLetter::class);

        $filters = $this->filters($request);

        return view('dokumen-aset.surat-masuk.rekap', [
            'letters'    => $this->query($filters)->get(),
            'filters'    => $filters,
            'categories' => IncomingLetter::categoryOptions(),
            'statuses'   => IncomingLetter::STATUSES,
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        Gate::authorize('report', IncomingLetter::class);

        $filters = $this->filters($request);

        $pdf = Pdf::loadView('dokumen-aset.surat-masuk.rekap-pdf', [
            'letters'   => $this->query($filters)->get(),
            'filters'   => $filters,
            'printedBy' => $request->user()->name,
            'printedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('rekap-surat-masuk-' . now()->format('Ymd') . '.pdf');
    }

    /** Filter yang terisi saja: periode tanggal, kategori, status. */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
            'category'  => ['nullable', 'string', 'max:100'],
            'status'    => ['nullable', Rule::in(IncomingLetter::STATUSES)],
        ]);

        return array_filter($data, fn ($value) => $value !== null && $value !== '');
    }

    /** Surat Sudah Dihapus tidak ikut rekap (BR-04). */
    private function query(array $filters): Builder
    {
        return IncomingLetter::active()
            ->when(isset($filters['date_from']), fn ($q) => $q->whereDate('received_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn ($q) => $q->whereDate('received_date', '<=', $filters['date_to']))
            ->when(isset($filters['category']), fn ($q) => $q->where('category', $filters['category']))
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->orderBy('received_date')
            ->orderBy('id');
    }
}