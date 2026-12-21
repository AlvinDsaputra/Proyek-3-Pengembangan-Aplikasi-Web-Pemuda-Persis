<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\DokumenAset\Models\Aset;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class LabelAsetController extends Controller
{
    use AuthorizesRequests;

    private const FALLBACK_ORG_NAME = 'PD Pemuda Persis';

    public function show(Aset $aset): View
    {
        $this->authorize('label', $aset);

        $aset->load('type');

        // Isi QR: alamat halaman detail aset di sistem ini
        $qrSvg = QrCode::format('svg')
            ->size(180)
            ->margin(1)
            ->errorCorrection('M')
            ->generate(route('dokumen-aset.aset.show', $aset));

        return view('dokumen-aset.aset.label', [
            'aset' => $aset,
            'qrSvg' => $qrSvg,
            'orgName' => DB::table('organization_profiles')->value('org_name') ?: self::FALLBACK_ORG_NAME,
        ]);
    }
}
