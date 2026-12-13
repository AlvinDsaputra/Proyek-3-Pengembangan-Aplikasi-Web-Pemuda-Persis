<?php

namespace Tests\Feature\SuratKeluar\Concerns;

use Illuminate\Http\UploadedFile;

trait MakesDocxTemplates
{
    /** File .docx minimal yang berisi placeholder {{key}} untuk setiap key. */
    protected function docxWithPlaceholders(array $keys, string $name = 'template.docx'): UploadedFile
    {
        $runs = implode('', array_map(
            fn (string $key) => '<w:p><w:r><w:t>{{'.$key.'}}</w:t></w:r></w:p>',
            $keys
        ));

        $path = tempnam(sys_get_temp_dir(), 'docx');
        $zip  = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>');
        $zip->addFromString('word/document.xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$runs.'</w:body></w:document>');
        $zip->close();

        return new UploadedFile(
            $path,
            $name,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }
}
