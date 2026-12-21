<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\DokumenAset\Http\Requests\StoreAsetRequest;
use Modules\DokumenAset\Http\Requests\UpdateAsetRequest;
use Modules\DokumenAset\Models\AssetCondition;
use Modules\DokumenAset\Models\AssetType;
use Modules\DokumenAset\Models\Aset;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AsetController extends Controller
{
    use AuthorizesRequests;

    private const PER_PAGE = 10;
    private const ROUTE_SHOW = 'dokumen-aset.aset.show';
    private const PHOTO_DISK = 'local';
    private const PHOTO_DIR = 'assets';

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Aset::class);

        $request->validate([
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date', 'after_or_equal:tanggal_dari'],
        ], [
            'tanggal_dari.date' => 'Tanggal awal tidak valid.',
            'tanggal_sampai.date' => 'Tanggal akhir tidak valid.',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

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
        $aset = new Aset($request->safe()->except('photo'));
        $aset->status = Aset::STATUS_TERCATAT;
        $aset->created_by = $request->user()->id;

        if ($request->hasFile('photo')) {
            $aset->photo_path = $request->file('photo')->store(self::PHOTO_DIR, self::PHOTO_DISK);
        }

        $aset->save();

        return redirect()
            ->route(self::ROUTE_SHOW, $aset)
            ->with('success', 'Aset berhasil dicatat.');
    }

    public function show(Aset $aset): View
    {
        $this->authorize('view', $aset);

        $aset->load([
            'type',
            'condition',
            'creator',
            'histories' => fn ($query) => $query->latest('id'),
        ]);

        return view('dokumen-aset.aset.show', compact('aset'));
    }

    // Gambar ada di folder privat, jadi disajikan lewat rute yang mengecek hak akses
    public function foto(Aset $aset): StreamedResponse
    {
        $this->authorize('view', $aset);

        $disk = Storage::disk(self::PHOTO_DISK);

        abort_if($aset->photo_path === null || ! $disk->exists($aset->photo_path), 404);

        // Buang output liar yang sudah tertampung supaya data gambar tidak rusak
        if (ob_get_level() > 0) {
            ob_clean();
        }

        return $disk->response($aset->photo_path);
    }

    public function edit(Aset $aset): View
    {
        $this->authorize('update', $aset);

        return view('dokumen-aset.aset.edit', ['aset' => $aset] + $this->masterData());
    }

    public function update(UpdateAsetRequest $request, Aset $aset): RedirectResponse
    {
        $aset->fill($request->safe()->except('photo'));

        $fotoLama = null;

        if ($request->hasFile('photo')) {
            $fotoLama = $aset->photo_path;
            $aset->photo_path = $request->file('photo')->store(self::PHOTO_DIR, self::PHOTO_DISK);
        }

        // Tidak ada data yang berubah: tidak ada yang disimpan dan tidak masuk log
        if (! $aset->isDirty()) {
            return redirect()
                ->route(self::ROUTE_SHOW, $aset)
                ->with('info', 'Tidak ada perubahan data.');
        }

        $aset->save();

        // Gambar lama dibuang dari penyimpanan setelah gambar baru berhasil tersimpan
        if ($fotoLama !== null) {
            Storage::disk(self::PHOTO_DISK)->delete($fotoLama);
        }

        return redirect()
            ->route(self::ROUTE_SHOW, $aset)
            ->with('success', 'Data aset berhasil diperbarui.');
    }

    public function archive(Aset $aset): RedirectResponse
    {
        $this->authorize('archive', $aset);

        // Soft delete lewat status, data tetap tersimpan dan dapat dipulihkan
        $aset->update(['status' => Aset::STATUS_DIARSIPKAN]);

        return redirect()
            ->route('dokumen-aset.aset.index')
            ->with('success', 'Aset berhasil diarsipkan.');
    }

    public function restore(Aset $aset): RedirectResponse
    {
        $this->authorize('restore', $aset);

        $aset->update(['status' => Aset::STATUS_TERCATAT]);

        return redirect()
            ->route(self::ROUTE_SHOW, $aset)
            ->with('success', 'Aset berhasil dipulihkan.');
    }

    private function daftarQuery(Request $request): Builder
    {
        $search = $request->string('search')->trim()->toString();

        // Bawaannya Tercatat, Diarsipkan hanya tampil kalau difilter
        $status = $request->input('status') === Aset::STATUS_DIARSIPKAN
            ? Aset::STATUS_DIARSIPKAN
            : Aset::STATUS_TERCATAT;

        return Aset::query()
            ->with(['type', 'condition'])
            ->where('status', $status)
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
            ->when($request->filled('tanggal_dari'), function (Builder $q) use ($request) {
                $q->whereDate('acquired_at', '>=', $request->input('tanggal_dari'));
            })
            ->when($request->filled('tanggal_sampai'), function (Builder $q) use ($request) {
                $q->whereDate('acquired_at', '<=', $request->input('tanggal_sampai'));
            })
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
