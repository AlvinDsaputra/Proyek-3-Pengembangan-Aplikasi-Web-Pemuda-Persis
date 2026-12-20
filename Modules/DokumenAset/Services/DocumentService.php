<?php

namespace Modules\DokumenAset\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\DokumenAset\Models\Document;
use Throwable;

class DocumentService{
    public function store(array $data, UploadedFile $file, User $user): Document{
        // Disimpan di storage/app/private/documents (tidak bisa dibuka lewat URL langsung)
        $path = Storage::disk('local')->putFile('documents', $file);
        try {
            return Document::create([
                'title' => $data['title'],
                'type' => $data['type'],
                'document_category_id' => $data['document_category_id'],
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'is_public' => false,
                'status' => Document::STATUS_TERCATAT,
                'uploaded_by' => $user->id,
            ]);
        } catch (Throwable $e){
            // Kalau gagal menyimpan ke database, file yang sudah terunggah dihapus lagi
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }
    public function update(Document $document, array $data): Document {
        $document->update($data);
        return $document;
    }
    public function archive(Document $document): void {
        $document->update(['status' => Document::STATUS_DIARSIPKAN]);
    }
    public function restore(Document $document): void {
        $document->update(['status' => Document::STATUS_TERCATAT]);
    }
    public function setVisibility(Document $document, bool $isPublic): Document {
        $document->update(['is_public' => $isPublic]);

        return $document;
    }
}
