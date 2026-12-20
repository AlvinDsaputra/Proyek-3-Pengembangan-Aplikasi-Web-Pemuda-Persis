<?php

namespace Database\Seeders\Support;

use Barryvdh\DomPDF\Facade\Pdf;

class PlaceholderPdf
{
    public static function make(array $letter): string
    {
        $number = e($letter['number']);
        $sender = e($letter['sender']);
        $subject = e($letter['subject']);
        $category = e($letter['category']);
        $date = e($letter['date']);

        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <style>
                @page { margin: 45pt; }

                body {
                    font-family: DejaVu Sans, sans-serif;
                    font-size: 11pt;
                    color: #222;
                }

                h2 {
                    text-align: center;
                    font-size: 16pt;
                    margin-bottom: 8pt;
                }

                .subtitle {
                    text-align: center;
                    font-size: 10pt;
                    color: #555;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 24pt;
                }

                td {
                    padding: 6pt 0;
                    vertical-align: top;
                }

                .label {
                    width: 110pt;
                }

                .note {
                    margin-top: 35pt;
                    font-size: 9pt;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <h2>CONTOH SURAT MASUK</h2>
            <p class="subtitle">Dokumen demonstrasi</p>
            <hr>

            <table>
                <tr>
                    <td class="label">Nomor</td>
                    <td>: {$number}</td>
                </tr>
                <tr>
                    <td>Tanggal diterima</td>
                    <td>: {$date}</td>
                </tr>
                <tr>
                    <td>Pengirim</td>
                    <td>: {$sender}</td>
                </tr>
                <tr>
                    <td>Perihal</td>
                    <td>: {$subject}</td>
                </tr>
                <tr>
                    <td>Kategori</td>
                    <td>: {$category}</td>
                </tr>
            </table>

            <p class="note">
                Dokumen contoh untuk data demo surat masuk.
            </p>
        </body>
        </html>
        HTML;

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->output();
    }
}