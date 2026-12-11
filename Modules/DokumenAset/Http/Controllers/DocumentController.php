<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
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
        return redirect()
            ->route('dokumen-aset.dokumen.create')
            ->with('success', 'Dokumen berhasil diunggah.');
    }
}
