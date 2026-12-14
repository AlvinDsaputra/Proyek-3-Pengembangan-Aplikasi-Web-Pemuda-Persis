<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\DokumenAset\Http\Requests\StoreAsetRequest;
use Modules\DokumenAset\Http\Requests\UpdateAsetRequest;
use Modules\DokumenAset\Models\AssetCondition;
use Modules\DokumenAset\Models\AssetType;
use Modules\DokumenAset\Models\Aset;

class AsetController extends Controller
{
    use AuthorizesRequests;

    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);

        $asets = $this->daftarQuery($request)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        if ($request->ajax()) {
            return view('dokumen-aset.aset._table', ['asets' => $asets]);
        }
        
        return view('dokumen-aset.aset.index', ['asets' => $asets] + $this->masterData());
    }

    public function create(): View
    {
        $this->authorize('create', Aset::class);

        return view('dokumen-aset.aset.create', $this->masterData());
    }

    public function store(StoreAsetRequest $request): RedirectResponse
    {
        $aset = new Aset($request->validated());
        $aset->status = Aset::STATUS_TERCATAT;
        $aset->created_by = $request->user()->id;
        $aset->save();

        return redirect()
            ->route('dokumen-aset.aset.show', $aset)
            ->with('success', 'Aset berhasil dicatat.');
    }

    public function show(Aset $aset): View
    {
        $this->authorize('view', $aset);

        $aset->load([
            'type',
            'condition',
            'creator',
            'histories' => fn ($query) => $query->with('actor')->latest('id'),
        ]);

        return view('dokumen-aset.aset.show', compact('aset'));
    }

    public function edit(Aset $aset): View
    {
        $this->authorize('update', $aset);

        return view('dokumen-aset.aset.edit', ['aset' => $aset] + $this->masterData());
    }

    public function update(UpdateAsetRequest $request, Aset $aset): RedirectResponse
    {
        $aset->fill($request->validated());

        // Tidak ada data yang berubah: status dan riwayat dibiarkan
        if (! $aset->isDirty()) {
            return redirect()
                ->route('dokumen-aset.aset.show', $aset)
                ->with('info', 'Tidak ada perubahan data.');
        }

        $aset->status = Aset::STATUS_DIPERBARUI;
        $aset->save();

        return redirect()
            ->route('dokumen-aset.aset.show', $aset)
            ->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Aset $aset): RedirectResponse
    {
        $this->authorize('delete', $aset);

        // Soft delete lewat status, data tetap tersimpan
        $aset->update(['status' => Aset::STATUS_DIHAPUS]);

        return redirect()
            ->route('dokumen-aset.aset.index')
            ->with('success', 'Aset berhasil dihapus dari daftar.');
    }

    private function daftarQuery(Request $request): Builder
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->input('status');

        return Aset::query()
            ->with(['type', 'condition'])
            ->aktif()
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                        ->orWhere('inventory_number', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('asset_type_id'), function (Builder $q) use ($request) {
                $q->where('asset_type_id', $request->integer('asset_type_id'));
            })
            ->when($request->filled('asset_condition_id'), function (Builder $q) use ($request) {
                $q->where('asset_condition_id', $request->integer('asset_condition_id'));
            })
            ->when(
                in_array($status, [Aset::STATUS_TERCATAT, Aset::STATUS_DIPERBARUI], true),
                fn (Builder $q) => $q->where('status', $status)
            )
            ->latest('id');
    }

    private function masterData(): array
    {
        return [
            'types' => AssetType::orderBy('name')->get(),
            'conditions' => AssetCondition::orderBy('id')->get(),
        ];
    }
}
