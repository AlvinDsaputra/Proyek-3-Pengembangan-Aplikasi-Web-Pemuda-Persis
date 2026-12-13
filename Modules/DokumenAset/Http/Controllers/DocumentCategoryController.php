<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\DokumenAset\Http\Requests\DocumentCategoryRequest;
use Modules\DokumenAset\Models\DocumentCategory;

class DocumentCategoryController extends Controller{
    public function index(Request $request): View{
        $categories = DocumentCategory::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%');
            })
            ->withCount('documents')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        return view('dokumen-aset.kategori.index', compact('categories'));
    }
    public function create(): View{
        return view('dokumen-aset.kategori.create');
    }
    public function store(DocumentCategoryRequest $request): RedirectResponse{
        DocumentCategory::create($request->validated());
        return redirect()
            ->route('dokumen-aset.kategori.index')
            ->with('success', 'Kategori dokumen berhasil ditambahkan.');
    }
    public function edit(DocumentCategory $category): View{
        return view('dokumen-aset.kategori.edit', compact('category'));
    }
    public function update(DocumentCategoryRequest $request, DocumentCategory $category): RedirectResponse{
        $category->update($request->validated());
        return redirect()
            ->route('dokumen-aset.kategori.index')
            ->with('success', 'Kategori dokumen berhasil diperbarui.');
    }
    public function destroy(DocumentCategory $category): RedirectResponse{
        try {
            $category->delete();
            return redirect()
                ->route('dokumen-aset.kategori.index')
                ->with('success', 'Kategori dokumen berhasil dihapus.');
        } catch (QueryException $e) {
            return redirect()
                ->route('dokumen-aset.kategori.index')
                ->with('error', 'Kategori tidak dapat dihapus karena sudah dipakai oleh dokumen.');
        }
    }
}
