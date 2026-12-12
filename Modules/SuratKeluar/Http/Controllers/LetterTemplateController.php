<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\SuratKeluar\Http\Requests\LetterTemplateRequest;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;

class LetterTemplateController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', LetterTemplate::class);

        $templates = LetterTemplate::with('letterType')
            ->when($request->input('letter_type_id') === LetterTemplateRequest::GENERAL, fn ($q) => $q->general())
            ->when(
                $request->filled('letter_type_id') && $request->input('letter_type_id') !== LetterTemplateRequest::GENERAL,
                fn ($q) => $q->where('letter_type_id', $request->letter_type_id)
            )
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('default_subject', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $letterTypes = LetterType::orderBy('id')->get();

        return view('surat-keluar.master.templates.index', compact('templates', 'letterTypes'));
    }

    public function create(): View
    {
        $this->authorize('create', LetterTemplate::class);

        $letterTypes = LetterType::active()->orderBy('id')->get();

        return view('surat-keluar.master.templates.create', compact('letterTypes'));
    }

    public function store(LetterTemplateRequest $request): RedirectResponse
    {
        $this->authorize('create', LetterTemplate::class);

        $file = $request->file('template_file');
        $path = $file->store('letter-templates', 'local');
        $variables = LetterTemplate::extractPlaceholdersFromDocx(Storage::disk('local')->path($path));

        $template = new LetterTemplate($request->safe()->except('template_file'));
        $template->letter_type_id  = $request->letterTypeId();
        $template->file_path       = $path;
        $template->original_filename = $file->getClientOriginalName();
        $template->variables       = $variables;
        $template->is_active       = $request->boolean('is_active');
        $template->created_by      = $request->user()?->id;
        $template->save();

        return redirect()
            ->route('surat-keluar.master.templates.index')
            ->with('success', 'Template surat berhasil diunggah.');
    }

    public function edit(LetterTemplate $template): View
    {
        $this->authorize('update', $template);

        $letterTypes = LetterType::orderBy('id')->get();

        return view('surat-keluar.master.templates.edit', compact('template', 'letterTypes'));
    }

    public function update(LetterTemplateRequest $request, LetterTemplate $template): RedirectResponse
    {
        $this->authorize('update', $template);

        $data = $request->safe()->except('template_file');
        $data['letter_type_id'] = $request->letterTypeId();
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('template_file')) {
            if ($template->file_path) {
                Storage::disk('local')->delete($template->file_path);
            }

            $file = $request->file('template_file');
            $path = $file->store('letter-templates', 'local');

            $data['file_path']        = $path;
            $data['original_filename'] = $file->getClientOriginalName();
            $data['variables']        = LetterTemplate::extractPlaceholdersFromDocx(Storage::disk('local')->path($path));
        }

        $template->update($data);

        return redirect()
            ->route('surat-keluar.master.templates.index')
            ->with('success', 'Template surat berhasil diperbarui.');
    }

    public function destroy(LetterTemplate $template): RedirectResponse
    {
        $this->authorize('delete', $template);

        if ($template->outgoingLetters()->exists()) {
            return redirect()
                ->route('surat-keluar.master.templates.index')
                ->with('error', 'Template tidak dapat dihapus karena sudah digunakan pada surat keluar. Silakan nonaktifkan statusnya.');
        }

        if ($template->file_path) {
            Storage::disk('local')->delete($template->file_path);
        }
        $template->delete();

        return redirect()
            ->route('surat-keluar.master.templates.index')
            ->with('success', 'Template surat berhasil dihapus.');
    }

    public function download(LetterTemplate $template): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorize('view', $template);

        abort_unless($template->file_path && Storage::disk('local')->exists($template->file_path), 404);

        return Storage::disk('local')->download(
            $template->file_path,
            $template->original_filename
        );
    }

    public function getByLetterType(Request $request, LetterType $letterType): JsonResponse
    {
        $user = $request->user();
        $allowed = $user !== null && (
            $user->can('viewAny', LetterTemplate::class)
            || $user->hasPermission('surat.draft.create')
            || $user->hasPermission('surat.draft.edit')
            || $user->hasPermission('surat.template.manage')
            || $user->hasRole('sekretaris')
        );
        abort_unless($allowed, 403);

        $templates = LetterTemplate::availableFor($letterType);

        // Halaman edit draf: template yang sudah dipakai tetap muncul walau tidak lagi jadi pilihan utama
        $current = $request->integer('current') ?: null;
        if ($current && ! $templates->contains('id', $current)) {
            $saved = LetterTemplate::find($current);
            if ($saved?->isUsableFor($letterType->id)) {
                $templates->push($saved);
            }
        }

        $templates = $templates
            ->map(fn (LetterTemplate $template) => [
                'id'              => $template->id,
                'name'            => $template->name,
                'is_general'      => $template->isGeneral(),
                'default_subject' => $template->default_subject,
                'fields'          => $template->inputVariableDefinitions()
                    ->map(fn ($variable) => $variable->toFieldArray())
                    ->all(),
            ]);

        return response()->json([
            'letter_type' => [
                'id'   => $letterType->id,
                'code' => $letterType->code,
                'name' => $letterType->name,
            ],
            'templates' => $templates,
        ]);
    }
}
