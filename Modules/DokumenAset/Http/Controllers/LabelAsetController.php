<?php

namespace Modules\DokumenAset\Http\Controllers;

use App\Http\Controllers\Controller;
use Composer\InstalledVersions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\DokumenAset\Models\Aset;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class LabelAsetController extends Controller
{
    use AuthorizesRequests;

    private const QR_PACKAGE = 'simplesoftwareio/simple-qrcode';
    private const FALLBACK_ORG_NAME = 'PD Pemuda Persis';
    private const LOCAL_HOSTS = ['localhost', '127.0.0.1', '::1', '[::1]'];

    public function show(Request $request, Aset $aset): View
    {
        $this->authorize('label', $aset);

        $aset->load('type');

        // Sumber isi QR: alamat halaman detail aset di sistem ini
        $qrUrl = route('dokumen-aset.aset.show', $aset);

        $qrSvg = QrCode::format('svg')
            ->size(180)
            ->margin(1)
            ->errorCorrection('M')
            ->generate($qrUrl);

        return view('dokumen-aset.aset.label', [
            'aset' => $aset,
            'qrSvg' => $qrSvg,
            'qrUrl' => $qrUrl,
            'qrLibVersion' => InstalledVersions::getPrettyVersion(self::QR_PACKAGE),
            'orgName' => DB::table('organization_profiles')->value('org_name') ?: self::FALLBACK_ORG_NAME,
            'hostLokal' => in_array($request->getHost(), self::LOCAL_HOSTS, true),
        ]);
    }
}
