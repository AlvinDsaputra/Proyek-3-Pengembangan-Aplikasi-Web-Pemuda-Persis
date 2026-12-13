<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\SuratKeluar\Http\Requests\LetterVariableRequest;
use Modules\SuratKeluar\Models\LetterVariable;

class LetterVariableController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', LetterVariable::class);

        $variables = LetterVariable::query()
            ->when($request->filled('group'), fn ($q) => $q->where('group', $request->group))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(fn ($q) => $q->where('key', 'like', "%{$request->search}%")
                    ->orWhere('label', 'like', "%{$request->search}%"));
            })
            ->orderByRaw("CASE `group` WHEN 'pembuka' THEN 1 WHEN 'isi' THEN 2 WHEN 'penutup' THEN 3 ELSE 4 END")
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return view('surat-keluar.master.variables.index', compact('variables'));
    }

    public function create(): View
    {
        $this->authorize('create', LetterVariable::class);

        return view('surat-keluar.master.variables.create');
    }

    public function store(LetterVariableRequest $request): RedirectResponse
    {
        $this->authorize('create', LetterVariable::class);

        $data = $request->validated();
        $data['source']      = LetterVariable::SOURCE_INPUT;
        $data['is_required'] = $request->boolean('is_required');

        LetterVariable::create($data);

        return redirect()
            ->route('surat-keluar.master.variables.index')
            ->with('success', 'Variabel surat berhasil ditambahkan.');
    }

    public function edit(LetterVariable $variable): View
    {
        $this->authorize('update', $variable);

        return view('surat-keluar.master.variables.edit', compact('variable'));
    }

    public function update(LetterVariableRequest $request, LetterVariable $variable): RedirectResponse
    {
        $this->authorize('update', $variable);

        $data = $request->validated();

        // Variabel sistem/form diisi oleh aplikasi, jadi pengaturan input tidak berlaku
        if (! $variable->isInput()) {
            $data = array_intersect_key($data, array_flip(['label', 'group']));
        } else {
            $data['is_required'] = $request->boolean('is_required');
        }

        $variable->update($data);

        return redirect()
            ->route('surat-keluar.master.variables.index')
            ->with('success', 'Variabel surat berhasil diperbarui.');
    }

    public function destroy(LetterVariable $variable): RedirectResponse
    {
        $this->authorize('delete', $variable);

        if (! $variable->isInput()) {
            return back()->with('error', 'Variabel sistem tidak dapat dihapus.');
        }

        $usage = $variable->usageCount();
        if ($usage > 0) {
            return back()->with('error', "Variabel {$variable->key} masih dipakai oleh {$usage} template. Hapus atau ganti template tersebut terlebih dahulu.");
        }

        $variable->delete();

        return redirect()
            ->route('surat-keluar.master.variables.index')
            ->with('success', 'Variabel surat berhasil dihapus.');
    }
}
