<?php

namespace Modules\SharedCore\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\SharedCore\Http\Requests\ActivatePeriodRequest;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Services\PeriodHandoverService;

class OrganizationalPeriodController extends Controller
{
    public function __construct(
        private readonly PeriodHandoverService $handoverService,
    ) {}

    public function index(): View
    {
        $periods = OrganizationalPeriod::query()
            ->with('activatedBy')
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();

        $currentKetuas = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'ketua'))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'npa']);

        $ketuaCandidates = User::query()
            ->whereDoesntHave('roles', fn ($q) => $q->where('slug', 'superadmin'))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'npa', 'is_active']);

        return view('shared-core::periods.index', compact(
            'periods',
            'currentKetuas',
            'ketuaCandidates',
        ));
    }

    public function create(): View
    {
        return view('shared-core::periods.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after:start_date'],
        ], [
            'name.required'       => 'Nama periode wajib diisi.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required'   => 'Tanggal selesai wajib diisi.',
            'end_date.after'      => 'Tanggal selesai harus lebih lambat dari tanggal mulai.',
        ]);

        OrganizationalPeriod::create($data);

        return redirect()->route('admin.periods.index')
            ->with('success', 'Periode kepengurusan berhasil ditambahkan.');
    }

    public function activate(ActivatePeriodRequest $request, OrganizationalPeriod $period): RedirectResponse
    {
        $newKetua = $request->filled('new_ketua_id')
            ? User::findOrFail($request->integer('new_ketua_id'))
            : null;

        $result = $this->handoverService->activatePeriodWithHandover(
            $period,
            $request->user(),
            $newKetua,
            $request->boolean('deactivate_previous_ketua', true),
        );

        $message = "Periode \"{$period->name}\" berhasil diaktifkan dan urutan nomor surat dimulai ulang dari 001.";

        if ($newKetua !== null) {
            $message .= " Akun Ketua PD ditetapkan ke {$newKetua->name}.";
            if (! empty($result['deactivated_ketua_ids'])) {
                $message .= ' Akun Ketua PD periode sebelumnya telah dinonaktifkan.';
            }
        }

        return redirect()->route('admin.periods.index')->with('success', $message);
    }
}
