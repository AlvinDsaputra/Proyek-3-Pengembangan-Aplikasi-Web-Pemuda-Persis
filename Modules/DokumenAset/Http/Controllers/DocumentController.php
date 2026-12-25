<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;
use Modules\DokumenAset\Http\Requests\UpdateDocumentRequest;
use Modules\DokumenAset\Http\Requests\DocumentRequest;
use Modules\DokumenAset\Models\Document;
use Modules\DokumenAset\Models\DocumentCategory;
use Modules\DokumenAset\Services\DocumentService;

class DocumentController extends Controller{
    public function create(): View{
        return view('dokumen-aset.dokumen.create', [
            'categories' => DocumentCategory::orderBy('name')->get(),
            'types' => Document::TYPES,
        ]);
    }
    public function store(DocumentRequest $request, DocumentService $service): RedirectResponse{
        $service->store(
            $request->safe()->except('file'),
            $request->file('file'),
            $request->user()
        );
        return redirect()->route('dokumen-aset.dokumen.index')
            ->with('success', 'Dokumen berhasil diunggah.');
    }
    public function index(Request $request) {
        $user = $request->user();
        $bisaLihatArsip = Document::bisaLihatPrivat($user);
        $lihatArsip = $bisaLihatArsip && $request->boolean('arsip');

        $documents = Document::query()
            ->when($lihatArsip, fn ($query) => $query->diarsipkan(), fn ($query) => $query->aktif())
            ->dapatDilihatOleh($user)
            ->with(['category', 'uploader'])
            ->when($request->filled('q'), fn ($query) =>
                $query->where('title', 'like', '%'.$request->q.'%'))
            ->when($request->filled('type'), fn ($query) =>
                $query->where('type', $request->type))
            ->when($request->filled('category'), fn ($query) =>
                $query->where('document_category_id', $request->category))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('dokumen-aset.dokumen.index', [
            'documents'      => $documents,
            'categories'     => DocumentCategory::orderBy('name')->get(),
            'types'          => Document::TYPES,
            'lihatArsip'     => $lihatArsip,
            'bisaLihatArsip' => $bisaLihatArsip,
        ]);
    }
    public function download(Request $request, Document $document) {
        $pengurus = Document::bisaLihatPrivat($request->user());
        abort_if($document->status === Document::STATUS_DIARSIPKAN && ! $pengurus, 404);
        abort_if(! $document->is_public && ! $pengurus, 403);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);
        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }
    public function edit(Document $document) {
        Gate::authorize('update', $document);
        return view('dokumen-aset.dokumen.edit', [
            'document' => $document,
            'categories' => DocumentCategory::orderBy('name')->get(),
            'types' => Document::TYPES,
        ]);
    }
    public function update(UpdateDocumentRequest $request, Document $document, DocumentService $service) {
        $document->fill($request->validated());
        if (! $document->isDirty()) {
            return redirect()->route('dokumen-aset.dokumen.index')
                ->with('success', 'Tidak ada perubahan yang disimpan.');
        }
        $service->update($document, $request->validated());
        return redirect()->route('dokumen-aset.dokumen.index')
            ->with('success', 'Dokumen berhasil diperbarui.');
    }
    public function archive(Document $document, DocumentService $service) {
        Gate::authorize('archive', $document);
        $service->archive($document);
        return back()->with('success', 'Dokumen berhasil diarsipkan.');
    }
    public function restore(Document $document, DocumentService $service) {
        Gate::authorize('restore', $document);
        $service->restore($document);
        return back()->with('success', 'Dokumen berhasil dipulihkan.');
    }
    public function updateVisibility(Request $request, Document $document, DocumentService $service) {
        Gate::authorize('setVisibility', $document);

        $data = $request->validate(['is_public' => ['required', 'boolean']]);
        $isPublic = (bool) $data['is_public'];

        $service->setVisibility($document, $isPublic);

        return back()->with('success', $isPublic
            ? 'Dokumen sekarang Publik.'
            : 'Dokumen sekarang Privat.');
    }
}
