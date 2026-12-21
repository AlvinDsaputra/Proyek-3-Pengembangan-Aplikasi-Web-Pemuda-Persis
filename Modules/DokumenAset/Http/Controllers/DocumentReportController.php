<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\DokumenAset\Models\Document;
use Modules\DokumenAset\Models\DocumentCategory;
use Modules\DokumenAset\Services\DocumentRecapExcelService;
use Symfony\Component\HttpFoundation\Response;

class DocumentReportController extends Controller {
    private const ACCESSES = ['publik' => 'Publik', 'privat' => 'Privat'];
    private const STATUSES = [Document::STATUS_TERCATAT, Document::STATUS_DIARSIPKAN];
    public function index(Request $request): View {
        Gate::authorize('report', Document::class);
        $filters = $this->filters($request);
        return view('dokumen-aset.dokumen.rekap', [
            'documents'  => $this->query($filters)->get(),
            'filters'    => $filters,
            'categories' => DocumentCategory::orderBy('name')->get(),
            'types'      => Document::TYPES,
            'accesses'   => self::ACCESSES,
            'statuses'   => self::STATUSES,
        ]);
    }

    public function exportExcel(Request $request, DocumentRecapExcelService $service): Response {
        Gate::authorize('report', Document::class);
        $filters  = $this->filters($request);
        $workbook = $service->build([
            'documents'    => $this->query($filters)->get(),
            'filterLabels' => $this->filterLabels($filters),
            'generatedAt'  => now(),
        ]);
        return response($workbook['content'], 200, [
            'Content-Type'           => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition'    => 'attachment; filename="' . $workbook['filename'] . '"',
            'Cache-Control'          => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function filters(Request $request): array {
        $data = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
            'category'  => ['nullable', 'integer', 'exists:document_categories,id'],
            'type'      => ['nullable', Rule::in(Document::TYPES)],
            'access'    => ['nullable', Rule::in(array_keys(self::ACCESSES))],
            'status'    => ['nullable', Rule::in(self::STATUSES)],
        ]);
        return array_filter($data, fn ($value) => $value !== null && $value !== '');
    }

    private function query(array $filters): Builder {
        return Document::with('category')
            ->when(isset($filters['date_from']), fn ($q) => $q->whereDate('created_at', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn ($q) => $q->whereDate('created_at', '<=', $filters['date_to']))
            ->when(isset($filters['category']), fn ($q) => $q->where('document_category_id', $filters['category']))
            ->when(isset($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(isset($filters['access']), fn ($q) => $q->where('is_public', $filters['access'] === 'publik'))
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->orderBy('created_at')
            ->orderBy('id');
    }

    private function filterLabels(array $filters): array {
        $labels = [];
        if (isset($filters['date_from']) || isset($filters['date_to'])) {
            $from = isset($filters['date_from']) ? Carbon::parse($filters['date_from'])->format('d/m/Y') : '...';
            $to   = isset($filters['date_to']) ? Carbon::parse($filters['date_to'])->format('d/m/Y') : '...';
            $labels['Periode'] = "{$from} s.d. {$to}";
        }
        if (isset($filters['category'])) {
            $labels['Kategori'] = DocumentCategory::find($filters['category'])?->name ?? '-';
        }
        if (isset($filters['type'])) {
            $labels['Tipe'] = $filters['type'];
        }
        if (isset($filters['access'])) {
            $labels['Akses'] = self::ACCESSES[$filters['access']];
        }
        if (isset($filters['status'])) {
            $labels['Status'] = $filters['status'];
        }
        return $labels;
    }
}