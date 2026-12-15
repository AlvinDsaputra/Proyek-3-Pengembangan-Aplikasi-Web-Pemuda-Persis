<?php

namespace Modules\SuratKeluar\Services;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\SharedCore\Models\OrganizationProfile;
use Modules\SharedCore\Models\SignatureImage;
use Modules\SuratKeluar\Models\OutgoingLetter;

/**
 * Generator & pengarsip berkas PDF surat keluar final (DEV-07, FR-07, BR-05).
 *
 * Hanya memproses surat berstatus disetujui (approved / final), membubuhkan kop resmi,
 * nomor surat, titimangsa Pameungpeuk (Hijriah di atas Masehi), stempel organisasi,
 * serta tanda tangan Ketua PD (kiri) dan Sekretaris (kanan) beserta NPA.
 */
class LetterPdfService
{
    public function __construct(
        private readonly LetterPreviewService $previewService,
        private readonly LetterDocxService $docxService,
        private readonly LibreOfficeConverter $libreOffice,
    ) {}

    /**
     * Hasilkan berkas PDF final untuk surat yang sudah disetujui dan simpan ke Laravel Storage.
     * Jalur 1 (utama): isi .docx asli (+ TTD & Cap) lalu konversi langsung ke PDF via LibreOffice.
     * Jalur 2 (fallback otomatis): bila LibreOffice tidak tersedia/gagal atau tanpa template .docx, pakai DomPDF.
     */
    public function generateAndStore(OutgoingLetter $letter, bool $forceRegenerate = false): string
    {
        if (! $letter->isApprovedOrFinal()) {
            throw new \DomainException('PDF hanya dapat dihasilkan untuk surat yang sudah disetujui.');
        }

        if (! $forceRegenerate && ! empty($letter->pdf_path) && Storage::disk('local')->exists($letter->pdf_path)) {
            return $letter->pdf_path;
        }

        $binary = $this->generateBinaryViaLibreOffice($letter);

        if ($binary === null) {
            $viewData = $this->buildPdfViewData($letter);
            $pageLayout = $viewData['pageLayout'];

            $pdf = Pdf::loadView('surat-keluar.pdf.final', $viewData)
                ->setOption('isRemoteEnabled', false)
                ->setOption('isPhpEnabled', false);

            if (! empty($pageLayout['pageWPt']) && ! empty($pageLayout['pageHPt'])) {
                $pdf->setPaper([0, 0, (float) $pageLayout['pageWPt'], (float) $pageLayout['pageHPt']]);
            } else {
                $pdf->setPaper('a4', 'portrait');
            }

            $binary = $pdf->output();
        }

        $storagePath = $this->storagePathFor($letter);

        Storage::disk('local')->put($storagePath, $binary);

        $letter->forceFill(['pdf_path' => $storagePath])->save();

        return $storagePath;
    }

    /**
     * Jalur 1: isi placeholder & sisipkan gambar PNG TTD/Cap langsung di .docx asli,
     * lalu konversi ke PDF via LibreOffice headless. Mengembalikan null bila tidak tersedia/gagal.
     */
    private function generateBinaryViaLibreOffice(OutgoingLetter $letter): ?string
    {
        if (! $this->libreOffice->isAvailable()) {
            return null;
        }

        $letter->loadMissing(['letterType', 'letterTemplate', 'letterDestinationCode', 'createdBy', 'approvedBy']);

        $template = $letter->letterTemplate;
        if (! $template || ! $template->file_path || ! Storage::disk('local')->exists($template->file_path)) {
            return null;
        }

        $tempDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'surat-pdf-'.Str::random(12);
        $tempDocx = $tempDir.DIRECTORY_SEPARATOR.'final.docx';

        try {
            @mkdir($tempDir, 0777, true);

            $viewData = $this->buildPdfViewData($letter);
            $mediaPaths = $this->docxService->resolveMediaFilePaths($letter);
            $sourcePath = Storage::disk('local')->path($template->file_path);

            $this->docxService->buildFilledDocxFile($sourcePath, $viewData['variables'], $tempDocx, $mediaPaths);

            $pdfPath = $this->libreOffice->convertDocxToPdf($tempDocx, $tempDir);
            if ($pdfPath === null || ! is_file($pdfPath)) {
                return null;
            }

            $binary = @file_get_contents($pdfPath);

            return (is_string($binary) && str_starts_with($binary, '%PDF-')) ? $binary : null;
        } catch (\Throwable) {
            return null;
        } finally {
            if (is_dir($tempDir)) {
                foreach (@scandir($tempDir) ?: [] as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    @unlink($tempDir.DIRECTORY_SEPARATOR.$item);
                }
                @rmdir($tempDir);
            }
        }
    }

    /**
     * Susun data tampilan PDF final (juga dipakai untuk pengujian konten HTML sebelum render DomPDF).
     *
     * @return array<string, mixed>
     */
    public function buildPdfViewData(OutgoingLetter $letter): array
    {
        $letter->loadMissing(['letterType', 'letterTemplate', 'letterDestinationCode', 'createdBy', 'approvedBy']);

        $payload = [
            'letter_type_id'             => $letter->letter_type_id,
            'letter_template_id'         => $letter->letter_template_id,
            'letter_destination_code_id' => $letter->letter_destination_code_id,
            'letter_date'                => $letter->letter_date?->toDateString(),
            'subject'                    => $letter->subject,
            'recipient_name'             => $letter->recipient_name,
            'attachment'                 => $letter->attachment,
            'body'                       => $letter->body,
            'variables_data'             => $letter->variables_data ?? [],
        ];

        $variables = $this->previewService->resolveVariables($payload, $letter->createdBy, $letter);

        // Gunakan nama & NPA Ketua yang menyetujui surat bila tersedia
        $ketuaUser = $letter->approvedBy
            ?? User::whereHas('roles', fn ($q) => $q->where('slug', 'ketua'))->first();
        if ($ketuaUser) {
            $variables['nama_ketua'] = $ketuaUser->name;
            $variables['npa_ketua'] = $ketuaUser->npa ?: ($variables['npa_ketua'] ?? '-');
        }

        $sekretarisUser = $letter->createdBy;
        if ($sekretarisUser) {
            $variables['nama_sekretaris'] = $sekretarisUser->name;
            $variables['npa_sekretaris'] = $sekretarisUser->npa ?: ($variables['npa_sekretaris'] ?? '-');
        }

        $orgProfile = OrganizationProfile::current();
        $mediaAssets = [
            'ttd_ketua'      => $this->resolveSignatureDataUri($ketuaUser),
            'ttd_sekretaris' => $this->resolveSignatureDataUri($sekretarisUser),
            'cap_organisasi' => $this->resolveStampDataUri($orgProfile),
        ];

        $docxBodyHtml = null;
        $pageLayout = null;
        $template = $letter->letterTemplate;
        if ($template && $template->file_path && Storage::disk('local')->exists($template->file_path)) {
            $rendered = $this->previewService->renderDocxForPdf(
                Storage::disk('local')->path($template->file_path),
                $variables,
                $mediaAssets
            );
            $docxBodyHtml = $rendered['html'];
            $pageLayout = $rendered['pageLayout'];
        }

        return [
            'letter'       => $letter,
            'docxBodyHtml' => $docxBodyHtml,
            'pageLayout'   => $pageLayout,
            'variables'    => $variables,
            'mediaAssets'  => $mediaAssets,
            'bodyText'     => (string) ($letter->body ?? ''),
            'orgProfile'   => $orgProfile,
        ];
    }

    public function downloadFilename(OutgoingLetter $letter): string
    {
        $slug = Str::slug($letter->letter_number ?: 'surat-'.$letter->id);

        return 'surat-keluar-'.$slug.'.pdf';
    }

    private function storagePathFor(OutgoingLetter $letter): string
    {
        $slug = Str::slug($letter->letter_number ?: 'surat-'.$letter->id);

        return 'outgoing-letters/pdf/'.$letter->id.'-'.$slug.'.pdf';
    }

    private function resolveSignatureDataUri(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        $sig = SignatureImage::query()
            ->where('user_id', $user->id)
            ->active()
            ->latest('uploaded_at')
            ->first();

        if (! $sig || ! $sig->existsInStorage()) {
            return null;
        }

        return $this->fileToDataUri($sig->absolutePath());
    }

    private function resolveStampDataUri(?OrganizationProfile $profile): ?string
    {
        if (! $profile || ! $profile->existsStampInStorage()) {
            return null;
        }

        return $this->fileToDataUri(Storage::disk('local')->path($profile->stamp_path));
    }

    private function fileToDataUri(string $absolutePath): ?string
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            return null;
        }

        $binary = @file_get_contents($absolutePath);
        if (! is_string($binary) || $binary === '') {
            return null;
        }

        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif'         => 'image/gif',
            default       => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode($binary);
    }
}
