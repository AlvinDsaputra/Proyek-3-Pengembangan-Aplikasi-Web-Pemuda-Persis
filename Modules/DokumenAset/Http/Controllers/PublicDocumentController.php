<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\DokumenAset\Models\Document;
use Modules\DokumenAset\Models\DocumentCategory;

class PublicDocumentController extends Controller
{
    private function publik() {
        return Document::aktif()->where('is_public', true);
    }
    public function index(Request $request) {
        $documents = $this->publik()
            ->with('category')
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%' . $request->q . '%'))
            ->when($request->filled('category'), fn ($q) => $q->where('document_category_id', $request->category))
            ->latest()
            ->paginate(12)
            ->withQueryString();
        return view('dokumen-aset.publik.index', [
            'documents' => $documents,
            'categories' => DocumentCategory::orderBy('name')->get(),
        ]);
    }
    public function show(int $id) {
        $document = $this->publik()->findOrFail($id);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);
        return Storage::disk('local')->response($document->file_path, $document->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
    public function download(int $id) {
        $document = $this->publik()->findOrFail($id);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);
        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }
}
