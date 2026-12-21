<?php

namespace Modules\DokumenAset\Exceptions;

use RuntimeException;

/**
 * Kegagalan saat membuat berkas Excel rekap aset.
 */
class AsetRecapExportException extends RuntimeException
{
    public static function zipExtensionMissing(): self
    {
        return new self('Ekstensi PHP zip diperlukan untuk membuat berkas Excel.');
    }

    public static function tempFileFailed(): self
    {
        return new self('Gagal membuat berkas sementara untuk Excel.');
    }

    public static function archiveOpenFailed(): self
    {
        return new self('Gagal membuka arsip Excel.');
    }

    public static function readFailed(): self
    {
        return new self('Gagal membaca berkas Excel yang dibuat.');
    }
}
