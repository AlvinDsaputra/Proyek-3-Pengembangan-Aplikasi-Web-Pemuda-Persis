<?php

namespace Modules\SuratKeluar\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\SuratKeluar\Services\LetterDate;

/** Pratinjau teks tanggal surat untuk isian kalender di form draf. */
class LetterDatePreviewController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        return response()->json([
            'hari_tanggal' => LetterDate::dayDateText($data['date']),
            'masehi'       => LetterDate::masehiText($data['date']),
            'hijriah'      => LetterDate::hijriText($data['date']),
            'estimated'    => LetterDate::hijri($data['date'])['estimated'],
        ]);
    }
}
