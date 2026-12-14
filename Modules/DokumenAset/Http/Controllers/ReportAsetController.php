<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\DokumenAset\Models\AssetCondition;
use Modules\DokumenAset\Models\AssetType;
use Modules\DokumenAset\Models\Aset;

class ReportAsetController extends Controller
{
    use AuthorizesRequests;

    private const PER_PAGE = 15;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);

        $request->validate([
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date', 'after_or_equal:tanggal_dari'],
            'asset_type_id' => ['nullable', 'integer'],
            'asset_condition_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
        ], [
            'tanggal_dari.date' => 'Tanggal awal tidak valid.',
            'tanggal_sampai.date' => 'Tanggal akhir tidak valid.',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $asets = $this->rekapQuery($request)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('dokumen-aset.aset.rekap', [
            'asets' => $asets,
            'types' => AssetType::orderBy('name')->get(),
            'conditions' => AssetCondition::orderBy('id')->get(),
        ]);
    }

    private function rekapQuery(Request $request): Builder
    {
        $status = $request->input('status');

        return Aset::query()
            ->with(['type', 'condition'])
            ->when($request->filled('tanggal_dari'), function (Builder $q) use ($request) {
                $q->whereDate('acquired_at', '>=', $request->input('tanggal_dari'));
            })
            ->when($request->filled('tanggal_sampai'), function (Builder $q) use ($request) {
                $q->whereDate('acquired_at', '<=', $request->input('tanggal_sampai'));
            })
            ->when($request->filled('asset_type_id'), function (Builder $q) use ($request) {
                $q->where('asset_type_id', $request->integer('asset_type_id'));
            })
            ->when($request->filled('asset_condition_id'), function (Builder $q) use ($request) {
                $q->where('asset_condition_id', $request->integer('asset_condition_id'));
            })
            // Sudah Dihapus hanya tampil kalau difilter eksplisit (BR-04)
            ->when(
                $status === Aset::STATUS_DIHAPUS,
                fn (Builder $q) => $q->where('status', Aset::STATUS_DIHAPUS),
                fn (Builder $q) => $q->aktif()->when(
                    in_array($status, [Aset::STATUS_TERCATAT, Aset::STATUS_DIPERBARUI], true),
                    fn (Builder $w) => $w->where('status', $status)
                )
            )
            ->orderByDesc('acquired_at')
            ->orderByDesc('id');
    }
}
