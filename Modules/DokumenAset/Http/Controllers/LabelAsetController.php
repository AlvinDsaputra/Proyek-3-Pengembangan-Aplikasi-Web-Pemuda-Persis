<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;
use Modules\DokumenAset\Models\Aset;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class LabelAsetController extends Controller
{
    use AuthorizesRequests;

    public function show(Aset $aset): View
    {
        $this->authorize('label', $aset);

        $aset->load('type');

        // QR berisi alamat halaman detail aset
        $qrSvg = QrCode::format('svg')
            ->size(180)
            ->margin(1)
            ->errorCorrection('M')
            ->generate(route('dokumen-aset.aset.show', $aset));

        return view('dokumen-aset.aset.label', compact('aset', 'qrSvg'));
    }
}
