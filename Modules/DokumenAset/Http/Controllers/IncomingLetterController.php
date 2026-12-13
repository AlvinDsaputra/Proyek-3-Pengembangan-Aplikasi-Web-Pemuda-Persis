<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\DokumenAset\Http\Requests\StoreIncomingLetterRequest;
use Modules\DokumenAset\Http\Requests\UpdateIncomingLetterStatusRequest;
use Modules\DokumenAset\Models\IncomingLetter;
use Modules\DokumenAset\Services\IncomingLetterService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncomingLetterController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', IncomingLetter::class);

        $search = trim((string) $request->query('q', ''));

        $letters = IncomingLetter::active()
            ->when(
                in_array($request->query('status'), IncomingLetter::STATUSES, true),
                fn ($q) => $q->where('status', $request->query('status'))
            )
            ->when(
                $request->filled('category'),
                fn ($q) => $q->where('category', $request->query('category'))
            )
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('letter_number', 'like', "%{$search}%")
                      ->orWhere('sender', 'like', "%{$search}%")
                      ->orWhere('subject', 'like', "%{$search}%");
                });
            })
            ->latest('received_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('dokumen-aset.surat-masuk.index', [
            'letters'    => $letters,
            'categories' => $this->categories(),
            'statuses'   => IncomingLetter::STATUSES,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', IncomingLetter::class);

        return view('dokumen-aset.surat-masuk.create', [
            'categories' => $this->categories(),
        ]);
    }

    public function store(StoreIncomingLetterRequest $request, IncomingLetterService $service): RedirectResponse
    {
        Gate::authorize('create', IncomingLetter::class);

        $service->store(
            $request->safe()->except('file'),
            $request->file('file'),
            $request->user()
        );

        return redirect()
            ->route('dokumen-aset.surat-masuk.index')
            ->with('success', 'Surat masuk berhasil dicatat.');
    }

    public function show(IncomingLetter $incomingLetter): View
    {
        $this->ensureViewable($incomingLetter);

        $incomingLetter->load(['uploader', 'statusChangedBy', 'histories.user']);

        return view('dokumen-aset.surat-masuk.show', [
            'letter'   => $incomingLetter,
            'statuses' => IncomingLetter::STATUSES,
        ]);
    }

    public function download(IncomingLetter $incomingLetter): StreamedResponse
    {
        $this->ensureViewable($incomingLetter);

        $disk = Storage::disk(IncomingLetterService::DISK);

        abort_unless($disk->exists($incomingLetter->file_path), 404);

        return $disk->download($incomingLetter->file_path, $incomingLetter->original_name);
    }

    public function updateStatus(
        UpdateIncomingLetterStatusRequest $request,
        IncomingLetter $incomingLetter,
        IncomingLetterService $service
    ): RedirectResponse {
        Gate::authorize('updateStatus', $incomingLetter);

        $service->updateStatus($incomingLetter, $request->validated('status'), $request->user());

        return back()->with('success', 'Status surat masuk berhasil diperbarui.');
    }

    private function ensureViewable(IncomingLetter $letter): void
    {
        Gate::authorize('view', $letter);

        abort_if($letter->status === IncomingLetter::STATUS_DIHAPUS, 404);
    }

    private function categories()
    {
        return IncomingLetter::active()->distinct()->orderBy('category')->pluck('category');
    }
}