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
            ->when($request->filled('letter_type_id'), fn ($q) => $q->where('letter_type_id', $request->letter_type_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('default_subject', 'like', "%{$request->search}%");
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
        $variables = $this->extractVariables(Storage::disk('local')->path($path));

        $template = new LetterTemplate($request->safe()->except('template_file'));
        $template->file_path       = $path;
        $template->original_filename = $file->getClientOriginalName();
        $template->variables       = $variables;
        $template->is_active       = $request->boolean('is_active', true);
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
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('template_file')) {
            if ($template->file_path) {
                Storage::disk('local')->delete($template->file_path);
            }

            $file = $request->file('template_file');
            $path = $file->store('letter-templates', 'local');

            $data['file_path']        = $path;
            $data['original_filename'] = $file->getClientOriginalName();
            $data['variables']        = $this->extractVariables(Storage::disk('local')->path($path));
        }

        $template->update($data);

        return redirect()
            ->route('surat-keluar.master.templates.index')
            ->with('success', 'Template surat berhasil diperbarui.');
    }

    public function destroy(LetterTemplate $template): RedirectResponse
    {
        $this->authorize('delete', $template);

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

        abort_unless(Storage::disk('local')->exists($template->file_path), 404);

        return Storage::disk('local')->download(
            $template->file_path,
            $template->original_filename
        );
    }

    public function getByLetterType(LetterType $letterType): JsonResponse
    {
        $templates = $letterType->templates()
            ->active()
            ->select(['id', 'letter_type_id', 'name', 'default_subject', 'variables'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'letter_type' => [
                'id'   => $letterType->id,
                'code' => $letterType->code,
                'name' => $letterType->name,
            ],
            'templates' => $templates,
        ]);
    }

    private function extractVariables(string $filePath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (!$xml) {
            return [];
        }

        // Gabungkan semua node teks agar placeholder yang terpecah antar run tetap terdeteksi
        $dom = new \DOMDocument();
        @$dom->loadXML($xml);
        $nodes = $dom->getElementsByTagNameNS(
            'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
            't'
        );

        $fullText = '';
        foreach ($nodes as $node) {
            $fullText .= $node->textContent;
        }

        preg_match_all('/\{\{(\w+)\}\}/', $fullText, $matches);

        return array_values(array_unique($matches[1]));
    }
}
