<?php

namespace Modules\SuratKeluar\Services;

use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Konverter .docx -> .pdf menggunakan LibreOffice Headless (soffice) khusus unduh PDF final.
 *
 * Memakai pola hybrid: bila LibreOffice tidak terpasang atau gagal, mengembalikan null
 * agar LetterPdfService otomatis fallback ke DomPDF tanpa error.
 */
class LibreOfficeConverter
{
    private ?string $resolvedBinary = null;

    private bool $binaryChecked = false;

    public function isAvailable(): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        return $this->detectBinary() !== null;
    }

    public function detectBinary(): ?string
    {
        if ($this->binaryChecked) {
            return $this->resolvedBinary;
        }

        $this->binaryChecked = true;

        $configured = config('surat.libreoffice_binary', env('LIBREOFFICE_BINARY'));
        if (is_string($configured) && trim($configured) !== '' && is_file(trim($configured))) {
            $this->resolvedBinary = trim($configured);

            return $this->resolvedBinary;
        }

        $candidates = PHP_OS_FAMILY === 'Windows'
            ? [
                'C:\\Program Files\\LibreOffice\\program\\soffice.exe',
                'C:\\Program Files (x86)\\LibreOffice\\program\\soffice.exe',
            ]
            : [
                '/usr/bin/soffice',
                '/usr/bin/libreoffice',
                '/usr/local/bin/soffice',
                '/Applications/LibreOffice.app/Contents/MacOS/soffice',
            ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                $this->resolvedBinary = $path;

                return $this->resolvedBinary;
            }
        }

        return null;
    }

    /**
     * Konversi file .docx menjadi .pdf di direktori tujuan.
     * Mengembalikan path absolut file .pdf bila berhasil, atau null bila gagal/tidak tersedia.
     */
    public function convertDocxToPdf(string $docxAbsolutePath, string $outputDir): ?string
    {
        if (! $this->isAvailable() || ! is_file($docxAbsolutePath)) {
            return null;
        }

        $binary = $this->detectBinary();
        if ($binary === null) {
            return null;
        }

        @mkdir($outputDir, 0777, true);

        // Profil persisten di temp dir agar LibreOffice tidak inisialisasi ulang registry/font tiap kali konversi
        $warmProfileDir = rtrim(sys_get_temp_dir(), '\\/').DIRECTORY_SEPARATOR.'pemuda-persis-lo-profile';
        @mkdir($warmProfileDir, 0777, true);

        $lockFile = $warmProfileDir.DIRECTORY_SEPARATOR.'.convert.lock';
        $lockHandle = @fopen($lockFile, 'c+');
        $useTempProfile = true;

        if (is_resource($lockHandle) && @flock($lockHandle, LOCK_EX | LOCK_NB)) {
            $profileDir = $warmProfileDir;
            $useTempProfile = false;
        } else {
            if (is_resource($lockHandle)) {
                @fclose($lockHandle);
                $lockHandle = null;
            }
            $profileDir = rtrim(sys_get_temp_dir(), '\\/').DIRECTORY_SEPARATOR.'lo-profile-'.Str::random(12);
            @mkdir($profileDir, 0777, true);
        }

        $profileUri = $this->pathToFileUri($profileDir);

        try {
            $process = new Process([
                $binary,
                '--headless',
                '--nologo',
                '--nodefault',
                '--nofirststartwizard',
                '--norestore',
                '--nolockcheck',
                '-env:UserInstallation='.$profileUri,
                '--convert-to',
                'pdf:writer_pdf_Export',
                '--outdir',
                $outputDir,
                $docxAbsolutePath,
            ]);
            $process->setTimeout(30);
            $process->run();

            if (! $process->isSuccessful()) {
                return null;
            }

            $expectedPdf = rtrim($outputDir, '\\/').DIRECTORY_SEPARATOR
                .pathinfo($docxAbsolutePath, PATHINFO_FILENAME).'.pdf';

            if (! is_file($expectedPdf)) {
                return null;
            }

            $header = @file_get_contents($expectedPdf, false, null, 0, 5);
            if ($header !== '%PDF-') {
                return null;
            }

            return $expectedPdf;
        } catch (\Throwable) {
            return null;
        } finally {
            if (is_resource($lockHandle)) {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }
            if ($useTempProfile) {
                $this->deleteDirectory($profileDir);
            }
        }
    }

    private function pathToFileUri(string $path): string
    {
        $normalized = str_replace('\\', '/', $path);
        $segments = explode('/', $normalized);
        $encoded = [];

        foreach ($segments as $idx => $seg) {
            if ($idx === 0 && preg_match('/^[A-Za-z]:$/', $seg) === 1) {
                $encoded[] = $seg;
            } else {
                $encoded[] = rawurlencode($seg);
            }
        }

        $uriPath = implode('/', $encoded);

        return str_starts_with($uriPath, '/')
            ? 'file://'.$uriPath
            : 'file:///'.$uriPath;
    }

    private function isEnabled(): bool
    {
        $configured = config('surat.use_libreoffice');
        if ($configured !== null) {
            return (bool) $configured;
        }

        return ! app()->runningUnitTests();
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (@scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir.DIRECTORY_SEPARATOR.$item;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }
}
