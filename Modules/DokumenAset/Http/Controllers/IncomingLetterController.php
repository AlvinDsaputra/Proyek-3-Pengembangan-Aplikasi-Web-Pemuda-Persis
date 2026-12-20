<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\DokumenAset\Http\Requests\StoreIncomingLetterRequest;
use Modules\DokumenAset\Http\Requests\UpdateIncomingLetterRequest;
use Modules\DokumenAset\Http\Requests\UpdateIncomingLetterStatusRequest;
use Modules\DokumenAset\Models\IncomingLetter;
use Modules\DokumenAset\Services\IncomingLetterPdfService;
use Modules\DokumenAset\Services\IncomingLetterService;
use Modules\DokumenAset\Http\Requests\UpdateIncomingLetterVisibilityRequest;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class IncomingLetterController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', IncomingLetter::class);

        $canViewAll = Gate::allows('viewAll', IncomingLetter::class);

        $tab = $request->query('tab') === 'arsip'
            ? 'arsip'
            : 'aktif';

        $search = trim((string) $request->query('q', ''));

        $query = $tab === 'arsip'
            ? IncomingLetter::archived()
            : IncomingLetter::active();

        $letters = $query
            ->when(
                ! $canViewAll,
                fn ($q) => $q->where('is_public', true)
            )
            ->when(
                $request->filled('category'),
                fn ($q) => $q->where(
                    'category',
                    $request->query('category')
                )
            )
            ->when(
                $tab === 'aktif' &&
                in_array(
                    $request->query('status'),
                    [
                        IncomingLetter::STATUS_TERCATAT,
                        IncomingLetter::STATUS_DITINDAKLANJUTI,
                    ],
                    true
                ),
                fn ($q) => $q->where(
                    'status',
                    $request->query('status')
                )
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
            'letters' => $letters,
            'categories' => IncomingLetter::categoryOptions(! $canViewAll),
            'tab' => $tab,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', IncomingLetter::class);

        return view('dokumen-aset.surat-masuk.create', [
            'categories' => IncomingLetter::categoryOptions(),
        ]);
    }

    public function store(
        StoreIncomingLetterRequest $request,
        IncomingLetterService $service
    ): RedirectResponse {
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

        $incomingLetter->load('uploader');

        return view('dokumen-aset.surat-masuk.show', [
            'letter' => $incomingLetter,
        ]);
    }

    public function edit(IncomingLetter $incomingLetter): View
    {
        $this->ensureViewable($incomingLetter);

        Gate::authorize('create', IncomingLetter::class);

        abort_if(
            $incomingLetter->isArchived(),
            403,
            'Pulihkan surat terlebih dahulu sebelum mengedit.'
        );

        return view('dokumen-aset.surat-masuk.edit', [
            'letter' => $incomingLetter,
            'categories' => IncomingLetter::categoryOptions(),
        ]);
    }

    public function update(
        UpdateIncomingLetterRequest $request,
        IncomingLetter $incomingLetter
    ): RedirectResponse {
        $this->ensureViewable($incomingLetter);

        Gate::authorize('create', IncomingLetter::class);

        abort_if(
            $incomingLetter->isArchived(),
            403,
            'Pulihkan surat terlebih dahulu sebelum mengedit.'
        );

        $data = $request->safe()->only([
            'letter_number',
            'received_date',
            'sender',
            'subject',
            'category',
        ]);

        $disk = Storage::disk(IncomingLetterService::DISK);

        $oldPath = $incomingLetter->file_path;
        $newPath = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');

            $newPath = $disk->putFile(
                IncomingLetterService::DIRECTORY,
                $file
            );

            if ($newPath === false) {
                throw new RuntimeException(
                    'Gagal menyimpan file surat.'
                );
            }

            $data['file_path'] = $newPath;
            $data['original_name'] = $file->getClientOriginalName();
        }

        try {
            $incomingLetter->update($data);
        } catch (Throwable $e) {
            if ($newPath) {
                $disk->delete($newPath);
            }

            throw $e;
        }

        if ($newPath && $oldPath && $oldPath !== $newPath) {
            $disk->delete($oldPath);
        }

        return redirect()
            ->route(
                'dokumen-aset.surat-masuk.show',
                $incomingLetter
            )
            ->with(
                'success',
                'Dokumen surat masuk berhasil diperbarui.'
            );
    }

    public function download(
        IncomingLetter $incomingLetter,
        IncomingLetterPdfService $pdfService
    ): Response {
        $this->ensureViewable($incomingLetter);

        try {
            $content = $pdfService->convert($incomingLetter);
        } catch (RuntimeException $e) {
            return redirect()
                ->route(
                    'dokumen-aset.surat-masuk.show',
                    $incomingLetter
                )
                ->withErrors([
                    'download' => $e->getMessage(),
                ]);
        }

        $number = Str::ascii($incomingLetter->letter_number);

        $filename = preg_replace(
            '/[^A-Za-z0-9._-]+/',
            '-',
            $number
        );

        $filename = trim($filename, '.-');

        if ($filename === '') {
            $filename = 'surat-masuk-'.$incomingLetter->id;
        }

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' =>
                'attachment; filename="'.$filename.'.pdf"',
        ]);
    }

    public function updateStatus(
        UpdateIncomingLetterStatusRequest $request,
        IncomingLetter $incomingLetter,
        IncomingLetterService $service
    ): RedirectResponse {
        $this->ensureViewable($incomingLetter);

        Gate::authorize('updateStatus', $incomingLetter);

        $status = $request->validated('status');

        $service->updateStatus(
            $incomingLetter,
            $status,
            $request->user()
        );

        $tab = $status === IncomingLetter::STATUS_DIARSIPKAN
            ? 'arsip'
            : 'aktif';

        $message = match ($status) {
            IncomingLetter::STATUS_DIARSIPKAN =>
                'Surat berhasil diarsipkan.',

            IncomingLetter::STATUS_DITINDAKLANJUTI =>
                'Surat berhasil ditandai Ditindaklanjuti.',

            default =>
                'Surat berhasil dipulihkan ke Tercatat.',
        };

        return redirect()
            ->route('dokumen-aset.surat-masuk.index', [
                'tab' => $tab,
            ])
            ->with('success', $message);
    }

    public function updateVisibility(
        UpdateIncomingLetterVisibilityRequest $request,
        IncomingLetter $incomingLetter,
        IncomingLetterService $service
    ): RedirectResponse {
        $this->ensureViewable($incomingLetter);

        Gate::authorize('updateVisibility', $incomingLetter);

        $isPublic = $request->boolean('is_public');

        $service->updateVisibility($incomingLetter, $isPublic);

        return redirect()
            ->route('dokumen-aset.surat-masuk.show', $incomingLetter)
            ->with(
                'success',
                $isPublic
                    ? 'Surat berhasil dijadikan Publik.'
                    : 'Surat berhasil dijadikan Privat.'
            );
    }

    private function ensureViewable(IncomingLetter $letter): void
    {
        Gate::authorize('view', $letter);

        abort_if(
            $letter->status === IncomingLetter::STATUS_DIHAPUS,
            404
        );
    }
}