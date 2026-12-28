<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Modules\DokumenAset\Http\Controllers\DocumentCategoryController;
use Modules\DokumenAset\Http\Controllers\DocumentController;
use Modules\DokumenAset\Http\Controllers\DocumentReportController;
use Modules\DokumenAset\Http\Controllers\IncomingLetterController;
use Modules\DokumenAset\Http\Controllers\IncomingLetterRecapController;
use Modules\DokumenAset\Http\Controllers\PublicDocumentController;
use Modules\Kegiatan\Http\Controllers\ActivityAttendanceController;
use Modules\Kegiatan\Http\Controllers\ActivityEvaluationController;
use Modules\Kegiatan\Http\Controllers\ActivityManagementController;
use Modules\Kegiatan\Http\Controllers\ActivityMonitoringController;
use Modules\Kegiatan\Http\Controllers\ActivityRegistrationController;
use Modules\Kegiatan\Http\Controllers\ActivityReportController;
use Modules\Kegiatan\Http\Controllers\PublicActivityController;
use Modules\SharedCore\Http\Controllers\NotificationController;
use Modules\SharedCore\Http\Controllers\OrganizationalPeriodController;
use Modules\SharedCore\Http\Controllers\OrganizationProfileController;
use Modules\SharedCore\Http\Controllers\SignatureController;
use Modules\SharedCore\Http\Controllers\UserManagementController;
use Modules\SuratKeluar\Http\Controllers\HijriMonthController;
use Modules\SuratKeluar\Http\Controllers\LetterApprovalLogController;
use Modules\SuratKeluar\Http\Controllers\LetterDatePreviewController;
use Modules\SuratKeluar\Http\Controllers\LetterDestinationCodeController;
use Modules\SuratKeluar\Http\Controllers\LetterPdfController;
use Modules\SuratKeluar\Http\Controllers\LetterPreviewController;
use Modules\SuratKeluar\Http\Controllers\LetterTemplateController;
use Modules\SuratKeluar\Http\Controllers\LetterTypeController;
use Modules\SuratKeluar\Http\Controllers\LetterVariableController;
use Modules\SuratKeluar\Http\Controllers\OutgoingLetterApprovalController;
use Modules\SuratKeluar\Http\Controllers\OutgoingLetterController;
use Modules\SuratKeluar\Http\Controllers\OutgoingLetterRecapController;

// Dokumen Publik (tanpa login)
Route::get('/dokumen-publik', [PublicDocumentController::class, 'index'])->name('dokumen-publik.index');
Route::get('/dokumen-publik/{id}/lihat', [PublicDocumentController::class, 'show'])
    ->whereNumber('id')->name('dokumen-publik.show');
Route::get('/dokumen-publik/{id}/unduh', [PublicDocumentController::class, 'download'])
    ->whereNumber('id')->name('dokumen-publik.download');
// Kegiatan — Katalog & Detail Publik
Route::get('/', [PublicActivityController::class, 'index'])->name('kegiatan.index');
Route::get('/kegiatan', [PublicActivityController::class, 'index'])->name('kegiatan.catalog');
Route::get('/kegiatan/{activity}/daftar', [PublicActivityController::class, 'registrationLogin'])
    ->whereNumber('activity')->name('kegiatan.registration.login');
Route::middleware(['auth', 'can:kegiatan-manage'])
    ->prefix('kegiatan/sekretariat')->name('kegiatan.management.')
    ->group(function () {
        Route::get('/', [ActivityManagementController::class, 'index'])->name('index');
        Route::get('/buat', [ActivityManagementController::class, 'create'])->name('create');
        Route::post('/', [ActivityManagementController::class, 'store'])->name('store');
        Route::get('/{activity}/edit', [ActivityManagementController::class, 'edit'])
            ->whereNumber('activity')->name('edit');
        Route::put('/{activity}', [ActivityManagementController::class, 'update'])
            ->whereNumber('activity')->name('update');
        Route::post('/{activity}/publish', [ActivityManagementController::class, 'publish'])
            ->whereNumber('activity')->name('publish');
        Route::post('/{activity}/tutup', [ActivityManagementController::class, 'close'])
            ->whereNumber('activity')->name('close');
        Route::post('/{activity}/buka', [ActivityManagementController::class, 'reopen'])
            ->whereNumber('activity')->name('reopen');
        Route::get('/{activity}/cancel', [ActivityManagementController::class, 'cancel'])
            ->whereNumber('activity')->name('cancel.form');
        Route::post('/{activity}/cancel', [ActivityManagementController::class, 'storeCancellation'])
            ->whereNumber('activity')->name('cancel');
    });
Route::middleware('auth')->prefix('kegiatan')->name('kegiatan.')->group(function () {
    Route::middleware('can:kegiatan-monitor')->prefix('pemantauan')->name('monitoring.')->group(function () {
        Route::get('/', [ActivityMonitoringController::class, 'index'])->name('index');
    });
    Route::post('/{activity}/batalkan-pendaftaran', [ActivityRegistrationController::class, 'cancel'])
        ->whereNumber('activity')->name('registrations.cancel');
    Route::middleware('can:kegiatan-attendance')->prefix('presensi')->name('attendance.')->group(function () {
        Route::get('/', [ActivityAttendanceController::class, 'index'])->name('index');
        Route::get('/{session}', [ActivityAttendanceController::class, 'edit'])->whereNumber('session')->name('edit');
        Route::put('/{session}', [ActivityAttendanceController::class, 'update'])->whereNumber('session')->name('update');
    });
    Route::post('/{activity}/daftar', [ActivityRegistrationController::class, 'store'])
        ->whereNumber('activity')->name('registrations.store');
    Route::get('/laporan', [ActivityReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/{report}', [ActivityReportController::class, 'show'])
        ->where('report', 'rpt-0[123]')->name('reports.show');
    Route::get('/laporan/{report}/pdf', [ActivityReportController::class, 'download'])
        ->where('report', 'rpt-0[123]')->name('reports.pdf');
    Route::middleware('can:kegiatan-evaluate')->prefix('evaluasi')->name('evaluations.')->group(function () {
        Route::get('/', [ActivityEvaluationController::class, 'index'])->name('index');
        Route::get('/{activity}', [ActivityEvaluationController::class, 'edit'])->whereNumber('activity')->name('edit');
        Route::put('/{activity}', [ActivityEvaluationController::class, 'update'])->whereNumber('activity')->name('update');
    });
});
Route::get('/kegiatan/{id}', [PublicActivityController::class, 'show'])
    ->whereNumber('id')
    ->name('kegiatan.show');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');

    // Notifikasi In-App (FR-04)
    Route::prefix('notifikasi')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/{notification}/baca', [NotificationController::class, 'read'])->name('read');
        Route::patch('/baca-semua', [NotificationController::class, 'markAllRead'])->name('read-all');
    });
    // Surat Keluar — Master Jenis Surat, Kode Tujuan, & Template (DEV-02)
    Route::prefix('surat-keluar')->name('surat-keluar.')->group(function () {
        // Endpoint JSON Fetch Template (dapat diakses oleh Sekretaris maupun Bidang Administrasi)
        Route::get('/api/letter-types/{letter_type}/templates', [LetterTemplateController::class, 'getByLetterType'])
            ->name('api.templates.by-type');
        Route::get('/api/tanggal-surat', LetterDatePreviewController::class)->name('api.letter-date');

        // Pratinjau Surat Real-time & Surat Tersimpan (Sekretaris & Ketua PD — DEV-09)
        Route::post('draf/pratinjau', [LetterPreviewController::class, 'live'])->name('draf.preview-live');
        Route::get('draf/{draf}/pratinjau', [LetterPreviewController::class, 'show'])
            ->whereNumber('draf')
            ->name('draf.preview');

        // Unduh & Arsipkan Surat Final: PDF & DOCX (Sekretaris & Ketua PD — DEV-07)
        Route::get('draf/{draf}/pdf', [LetterPdfController::class, 'download'])
            ->whereNumber('draf')
            ->name('draf.pdf');
        Route::get('draf/{draf}/docx', [LetterPdfController::class, 'downloadDocx'])
            ->whereNumber('draf')
            ->name('draf.docx');

        // Draf Surat Keluar (Sekretaris)
        Route::resource('draf', OutgoingLetterController::class);
        Route::patch('draf/{draf}/submit', [OutgoingLetterController::class, 'submit'])->name('draf.submit');

        // Pemeriksaan & Persetujuan Surat Keluar (Ketua PD — DEV-04)
        Route::prefix('persetujuan')->name('persetujuan.')->group(function () {
            Route::get('/', [OutgoingLetterApprovalController::class, 'index'])->name('index');
            Route::get('/{letter}', [OutgoingLetterApprovalController::class, 'show'])->whereNumber('letter')->name('show');
            Route::patch('/{letter}/setujui', [OutgoingLetterApprovalController::class, 'approve'])->whereNumber('letter')->name('approve');
            Route::patch('/{letter}/revisi', [OutgoingLetterApprovalController::class, 'requestRevision'])->whereNumber('letter')->name('revision');
        });

        // Rekapitulasi & Ekspor PDF/Excel Surat Keluar (Sekretaris & Ketua PD — DEV-08)
        Route::get('rekap', [OutgoingLetterRecapController::class, 'index'])->name('rekap.index');
        Route::get('rekap/pdf', [OutgoingLetterRecapController::class, 'exportPdf'])->name('rekap.pdf');
        Route::get('rekap/excel', [OutgoingLetterRecapController::class, 'exportExcel'])->name('rekap.excel');

        // Log Persetujuan Surat (Sekretaris, Ketua PD, & Admin — DEV-08)
        Route::get('log-persetujuan', [LetterApprovalLogController::class, 'index'])->name('approval-logs.index');

        // CRUD Master Data (Dikunci Policy khusus Bidang Administrasi)
        Route::prefix('master')->name('master.')->group(function () {
            Route::get('/', fn () => redirect()->route('surat-keluar.master.letter-types.index'))->name('index');
            Route::resource('letter-types', LetterTypeController::class)->except(['show']);
            Route::resource('destination-codes', LetterDestinationCodeController::class)->except(['show']);
            Route::resource('templates', LetterTemplateController::class)->except(['show']);
            Route::resource('variables', LetterVariableController::class)->except(['show']);
            Route::resource('hijri-months', HijriMonthController::class)->except(['show', 'destroy']);
            Route::get('templates/{template}/download', [LetterTemplateController::class, 'download'])
                ->name('templates.download');
        });
    });
});

Route::middleware(['auth', 'permission:shared.periods.manage'])
    ->prefix('admin')->name('admin.')
    ->group(function () {
        Route::resource('periods', OrganizationalPeriodController::class)
            ->only(['index', 'create', 'store']);
        Route::patch('periods/{period}/activate', [OrganizationalPeriodController::class, 'activate'])
            ->name('periods.activate');
    });

Route::middleware(['auth', 'permission:shared.users.view'])
    ->prefix('admin/users')->name('admin.users.')
    ->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::get('/create', [UserManagementController::class, 'create'])
            ->middleware('permission:shared.users.create')->name('create');
        Route::post('/', [UserManagementController::class, 'store'])
            ->middleware('permission:shared.users.create')->name('store');
        Route::get('/{user}/edit', [UserManagementController::class, 'edit'])
            ->middleware('permission:shared.users.edit')->name('edit');
        Route::put('/{user}', [UserManagementController::class, 'update'])
            ->middleware('permission:shared.users.edit')->name('update');
        Route::patch('/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])
            ->middleware('permission:shared.users.toggle-active')->name('toggle-active');
        Route::post('/delegate-admin', [UserManagementController::class, 'delegateAdmin'])
            ->middleware('permission:shared.users.edit')->name('delegate-admin');
    });

Route::middleware(['auth', 'permission:shared.org-profile.edit'])
    ->prefix('admin/profil-organisasi')->name('admin.org-profile.')
    ->group(function () {
        Route::get('/', [OrganizationProfileController::class, 'edit'])->name('edit');
        Route::put('/', [OrganizationProfileController::class, 'update'])->name('update');
        Route::get('/cap/preview', [OrganizationProfileController::class, 'previewStamp'])->name('stamp.preview');
        Route::delete('/cap', [OrganizationProfileController::class, 'destroyStamp'])->name('stamp.destroy');
    });

Route::middleware(['auth', 'permission:shared.signature.upload'])
    ->prefix('tanda-tangan')->name('shared.signature.')
    ->group(function () {
        Route::get('/', [SignatureController::class, 'edit'])->name('edit');
        Route::post('/', [SignatureController::class, 'store'])->name('store');
        Route::get('/preview', [SignatureController::class, 'preview'])->name('preview');
        Route::delete('/', [SignatureController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'permission:dokumen.kategori.manage'])
    ->prefix('dokumen-aset')->name('dokumen-aset.')
    ->group(function () {
        Route::resource('kategori', DocumentCategoryController::class)
            ->parameters(['kategori' => 'category'])
            ->except(['show']);
    });
Route::middleware(['auth', 'permission:dokumen.report'])
    ->prefix('dokumen-aset')->name('dokumen-aset.')
    ->group(function () {
        Route::get('dokumen/rekap', [DocumentReportController::class, 'index'])->name('dokumen.rekap.index');
        Route::get('dokumen/rekap/excel', [DocumentReportController::class, 'exportExcel'])->name('dokumen.rekap.excel');
    });
Route::middleware(['auth', 'permission:dokumen.create'])
    ->prefix('dokumen-aset')->name('dokumen-aset.')
    ->group(function () {
        Route::resource('dokumen', DocumentController::class)
            ->parameters(['dokumen' => 'document'])
            ->only(['create', 'store']);
    });

Route::middleware(['auth', 'permission:dokumen.view'])
    ->prefix('dokumen-aset')->name('dokumen-aset.')
    ->group(function () {
        Route::get('dokumen', [DocumentController::class, 'index'])->name('dokumen.index');
        Route::get('dokumen/{document}/unduh', [DocumentController::class, 'download'])->name('dokumen.download');
    });

Route::middleware('auth')
    ->prefix('dokumen-aset/surat-masuk')
    ->name('dokumen-aset.surat-masuk.')
    ->group(function () {
        Route::get('/', [IncomingLetterController::class, 'index'])
            ->name('index');
        Route::get('/create', [IncomingLetterController::class, 'create'])
            ->name('create');
        Route::post('/', [IncomingLetterController::class, 'store'])
            ->name('store');
        Route::get('/rekap', [IncomingLetterRecapController::class, 'index'])
            ->name('rekap.index');
        Route::get('/rekap/excel', [IncomingLetterRecapController::class, 'exportExcel'])
            ->name('rekap.excel');
        Route::get('/{incomingLetter}', [IncomingLetterController::class, 'show'])
            ->whereNumber('incomingLetter')
            ->name('show');
        Route::get('/{incomingLetter}/edit', [IncomingLetterController::class, 'edit'])
            ->whereNumber('incomingLetter')
            ->name('edit');
        Route::patch('/{incomingLetter}', [IncomingLetterController::class, 'update'])
            ->whereNumber('incomingLetter')
            ->name('update');
        Route::get('/{incomingLetter}/file', [IncomingLetterController::class, 'download'])
            ->whereNumber('incomingLetter')
            ->name('download');
        Route::patch('/{incomingLetter}/status', [IncomingLetterController::class, 'updateStatus'])
            ->whereNumber('incomingLetter')
            ->name('update-status');
    });

Route::middleware(['auth', 'permission:dokumen.edit'])
    ->prefix('dokumen-aset')->name('dokumen-aset.')
    ->group(function () {
        Route::resource('dokumen', DocumentController::class)
            ->parameters(['dokumen' => 'document'])
            ->only(['edit', 'update']);
    });

Route::middleware(['auth', 'permission:dokumen.delete'])
    ->prefix('dokumen-aset')->name('dokumen-aset.')
    ->group(function () {
        Route::patch('dokumen/{document}/arsip', [DocumentController::class, 'archive'])
            ->name('dokumen.archive');
        Route::patch('dokumen/{document}/pulihkan', [DocumentController::class, 'restore'])
            ->name('dokumen.restore');
    });

Route::middleware(['auth', 'permission:dokumen.set-visibility'])
        ->prefix('dokumen-aset')->name('dokumen-aset.')
        ->group(function () {
            Route::patch('dokumen/{document}/akses', [DocumentController::class, 'updateVisibility'])
                ->name('dokumen.visibility');
        });
require __DIR__.'/auth.php';
