<?php

namespace Tests\Feature\DokumenAset;

use App\Models\User;
use Database\Seeders\AsetSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Modules\DokumenAset\Models\AssetCondition;
use Modules\DokumenAset\Models\AssetType;
use Modules\DokumenAset\Models\Aset;
use Modules\DokumenAset\Models\RiwayatAset;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Tests\TestCase;
use ZipArchive;

class AssetManagementTest extends TestCase
{
    use RefreshDatabase;

    private const ROLE_BIDANG = 'bidang_administrasi';
    private const ROLE_SEKRETARIS = 'sekretaris';
    private const ROLE_KETUA = 'ketua';
    private const ROLE_ANGGOTA = 'anggota';

    private const NAMA_PROYEKTOR = 'Proyektor Epson';
    private const NAMA_MEJA = 'Meja Rapat';
    private const NAMA_LEMARI = 'Lemari Arsip Lama';

    private const TANGGAL_PEROLEHAN = '2026-01-10';
    private const TANGGAL_AWAL_FILTER = '2026-01-01';

    protected function setUp(): void
    {
        parent::setUp();

        // Penyimpanan palsu supaya pengujian tidak menulis ke storage/app/private yang asli
        Storage::fake('local');

        $this->seed(RolePermissionSeeder::class);
        $this->seed(AsetSeeder::class);
    }

    // ---------- Pembantu ----------

    private function userWithRole(string $slug): User
    {
        $roleId = DB::table('roles')->where('slug', $slug)->value('id');

        $user = User::factory()->create();
        $user->roles()->attach($roleId, [
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'inventory_number' => 'INV-001',
            'name' => self::NAMA_PROYEKTOR,
            'asset_type_id' => AssetType::orderBy('id')->value('id'),
            'asset_condition_id' => AssetCondition::orderBy('id')->value('id'),
            'acquired_at' => self::TANGGAL_PEROLEHAN,
            'quantity' => 2,
            'description' => 'Untuk rapat',
        ], $override);
    }

    private function buatAset(User $pencatat, array $override = []): Aset
    {
        $aset = new Aset(array_merge(
            $this->payload(),
            ['status' => Aset::STATUS_TERCATAT],
            $override
        ));
        $aset->created_by = $pencatat->id;
        $aset->save();

        return $aset;
    }

    private function bidang(): User
    {
        return $this->userWithRole(self::ROLE_BIDANG);
    }

    private function jenisId(string $nama): int
    {
        return (int) AssetType::where('name', $nama)->value('id');
    }

    private function kondisiId(string $nama): int
    {
        return (int) AssetCondition::where('name', $nama)->value('id');
    }

    /** @return list<string> */
    private function aksiRiwayat(Aset $aset): array
    {
        return RiwayatAset::where('asset_id', $aset->id)->orderBy('id')->pluck('action')->all();
    }

    private function gambar(string $nama = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($nama, 600, 400)->size(500);
    }

    // Membuka berkas .xlsx hasil unduhan dan mengembalikan XML lembar kerjanya.
    // Controller mengirim respons biasa (bukan stream), jadi isinya dibaca lewat getContent().
    private function isiSheetXlsx(TestResponse $response): string
    {
        $path = tempnam(sys_get_temp_dir(), 'tes_xlsx_');
        file_put_contents($path, $response->getContent());

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true, 'Hasil unduhan bukan berkas ZIP/XLSX yang valid.');
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($path);

        $this->assertNotFalse($xml, 'Lembar kerja tidak ditemukan di dalam berkas Excel.');

        return (string) $xml;
    }

    // ---------- Catat aset ----------

    public function test_bidang_administrasi_dapat_mencatat_aset(): void
    {
        $bidang = $this->bidang();

        $response = $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload());

        $aset = Aset::where('inventory_number', 'INV-001')->firstOrFail();

        $response->assertRedirect(route('dokumen-aset.aset.show', $aset))
            ->assertSessionHas('success', 'Aset berhasil dicatat.');
        $this->assertSame(Aset::STATUS_TERCATAT, $aset->status);
        $this->assertSame($bidang->id, (int) $aset->created_by);
        $this->assertNull($aset->photo_path);
        $this->assertNull($aset->acquisition_price);
        $this->assertSame([RiwayatAset::ACTION_DICATAT], $this->aksiRiwayat($aset));
    }

    public function test_catat_aset_ditolak_jika_isian_wajib_kosong(): void
    {
        $this->actingAs($this->bidang())
            ->post(route('dokumen-aset.aset.store'), [])
            ->assertSessionHasErrors([
                'inventory_number',
                'name',
                'asset_type_id',
                'asset_condition_id',
                'acquired_at',
            ]);

        $this->assertDatabaseCount('assets', 0);
    }

    public function test_jumlah_dan_harga_boleh_nol_atau_kosong_tetapi_tidak_boleh_negatif(): void
    {
        $bidang = $this->bidang();

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'inventory_number' => 'INV-NOL',
                'quantity' => 0,
                'acquisition_price' => 0,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'inventory_number' => 'INV-KOSONG',
                'quantity' => null,
                'acquisition_price' => null,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'inventory_number' => 'INV-NEGATIF',
                'quantity' => -1,
                'acquisition_price' => -5,
            ]))
            ->assertSessionHasErrors(['quantity', 'acquisition_price']);

        $this->assertDatabaseHas('assets', ['inventory_number' => 'INV-NOL', 'quantity' => 0, 'acquisition_price' => 0]);
        $this->assertDatabaseHas('assets', ['inventory_number' => 'INV-KOSONG', 'quantity' => null, 'acquisition_price' => null]);
        $this->assertDatabaseMissing('assets', ['inventory_number' => 'INV-NEGATIF']);
    }

    public function test_tanggal_perolehan_tidak_boleh_di_masa_depan(): void
    {
        $this->actingAs($this->bidang())
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'acquired_at' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('acquired_at');
    }

    public function test_nomor_inventaris_harus_unik_termasuk_aset_yang_diarsipkan(): void
    {
        $bidang = $this->bidang();
        $this->buatAset($bidang, ['inventory_number' => 'INV-AKTIF']);
        $this->buatAset($bidang, ['inventory_number' => 'INV-ARSIP', 'status' => Aset::STATUS_DIARSIPKAN]);

        foreach (['INV-AKTIF', 'INV-ARSIP'] as $nomor) {
            $this->actingAs($bidang)
                ->post(route('dokumen-aset.aset.store'), $this->payload([
                    'inventory_number' => $nomor,
                    'name' => 'Aset Pengganti',
                ]))
                ->assertSessionHasErrors('inventory_number');
        }

        $this->assertDatabaseCount('assets', 2);
    }

    public function test_catat_aset_dengan_gambar_menyimpan_file_di_penyimpanan_privat(): void
    {
        $this->actingAs($this->bidang())
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'acquisition_price' => 1500000,
                'photo' => $this->gambar(),
            ]))
            ->assertSessionHasNoErrors();

        $aset = Aset::firstOrFail();

        $this->assertNotNull($aset->photo_path);
        $this->assertStringStartsWith('assets/', $aset->photo_path);
        $this->assertSame(1500000, $aset->acquisition_price);
        Storage::disk('local')->assertExists($aset->photo_path);
    }

    public function test_gambar_hanya_boleh_jpg_atau_png_maksimal_2_mb(): void
    {
        $bidang = $this->bidang();

        $tidakValid = [
            'pdf' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            'gif' => UploadedFile::fake()->image('animasi.gif'),
            'terlalu besar' => UploadedFile::fake()->image('besar.jpg')->size(3000),
        ];

        foreach ($tidakValid as $berkas) {
            $this->actingAs($bidang)
                ->post(route('dokumen-aset.aset.store'), $this->payload(['photo' => $berkas]))
                ->assertSessionHasErrors('photo');
        }

        $this->assertDatabaseCount('assets', 0);

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload(['photo' => $this->gambar('foto.png')]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('assets', 1);
    }

    // ---------- Ubah aset ----------

    public function test_pencatat_mengubah_aset_status_tetap_tercatat_dan_perubahan_masuk_log(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->put(route('dokumen-aset.aset.update', $aset), $this->payload([
                'asset_condition_id' => $this->kondisiId('Rusak'),
                'quantity' => 5,
            ]))
            ->assertRedirect(route('dokumen-aset.aset.show', $aset))
            ->assertSessionHas('success', 'Data aset berhasil diperbarui.');

        $aset->refresh();

        // "Diperbarui" hanya pesan sukses dan nama aksi di log, bukan status aset
        $this->assertSame(Aset::STATUS_TERCATAT, $aset->status);
        $this->assertSame(5, $aset->quantity);

        $riwayat = RiwayatAset::where('asset_id', $aset->id)
            ->where('action', RiwayatAset::ACTION_DIPERBARUI)
            ->firstOrFail();

        $this->assertSame('Data diubah: Kondisi, Jumlah', $riwayat->description);
        $this->assertNotNull($riwayat->created_at);
    }

    public function test_perubahan_harga_perolehan_tercatat_di_log(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->put(route('dokumen-aset.aset.update', $aset), $this->payload(['acquisition_price' => 2500000]))
            ->assertSessionHas('success');

        $riwayat = RiwayatAset::where('asset_id', $aset->id)
            ->where('action', RiwayatAset::ACTION_DIPERBARUI)
            ->firstOrFail();

        $this->assertSame(2500000, $aset->fresh()->acquisition_price);
        $this->assertSame('Data diubah: Harga perolehan', $riwayat->description);
    }

    public function test_ubah_tanpa_perubahan_tidak_membuat_riwayat(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);
        $jumlahRiwayat = RiwayatAset::where('asset_id', $aset->id)->count();

        $this->actingAs($bidang)
            ->put(route('dokumen-aset.aset.update', $aset), $this->payload())
            ->assertRedirect(route('dokumen-aset.aset.show', $aset))
            ->assertSessionHas('info', 'Tidak ada perubahan data.');

        $this->assertSame(Aset::STATUS_TERCATAT, $aset->fresh()->status);
        $this->assertSame($jumlahRiwayat, RiwayatAset::where('asset_id', $aset->id)->count());
    }

    public function test_mengganti_gambar_menghapus_gambar_lama_dan_mencatat_log(): void
    {
        $bidang = $this->bidang();

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload(['photo' => $this->gambar()]));

        $aset = Aset::firstOrFail();
        $fotoLama = $aset->photo_path;
        Storage::disk('local')->assertExists($fotoLama);

        $this->actingAs($bidang)
            ->put(route('dokumen-aset.aset.update', $aset), $this->payload(['photo' => $this->gambar('baru.png')]))
            ->assertSessionHas('success');

        $aset->refresh();

        $this->assertNotSame($fotoLama, $aset->photo_path);
        Storage::disk('local')->assertMissing($fotoLama);
        Storage::disk('local')->assertExists($aset->photo_path);

        $riwayat = RiwayatAset::where('asset_id', $aset->id)
            ->where('action', RiwayatAset::ACTION_DIPERBARUI)
            ->firstOrFail();

        $this->assertSame('Data diubah: Gambar', $riwayat->description);
    }

    public function test_form_catat_dan_ubah_dapat_mengunggah_file(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="photo"', false)
            ->assertSee('name="acquisition_price"', false);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.edit', $aset))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false);
    }

    // ---------- Hak akses ----------

    public function test_sekretaris_dan_ketua_tidak_dapat_mencatat_mengubah_mengarsipkan_atau_memulihkan(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);
        $arsip = $this->buatAset($bidang, ['inventory_number' => 'INV-ARSIP', 'status' => Aset::STATUS_DIARSIPKAN]);

        foreach ([self::ROLE_SEKRETARIS, self::ROLE_KETUA] as $slug) {
            $user = $this->userWithRole($slug);

            $this->actingAs($user)
                ->post(route('dokumen-aset.aset.store'), $this->payload(['inventory_number' => 'INV-X']))
                ->assertForbidden();

            $this->actingAs($user)->get(route('dokumen-aset.aset.edit', $aset))->assertForbidden();

            $this->actingAs($user)
                ->put(route('dokumen-aset.aset.update', $aset), $this->payload(['name' => 'Diubah']))
                ->assertForbidden();

            $this->actingAs($user)->patch(route('dokumen-aset.aset.archive', $aset))->assertForbidden();
            $this->actingAs($user)->patch(route('dokumen-aset.aset.restore', $arsip))->assertForbidden();
        }

        $this->assertSame(Aset::STATUS_TERCATAT, $aset->fresh()->status);
        $this->assertSame(self::NAMA_PROYEKTOR, $aset->fresh()->name);
        $this->assertSame(Aset::STATUS_DIARSIPKAN, $arsip->fresh()->status);
        $this->assertDatabaseMissing('assets', ['inventory_number' => 'INV-X']);
    }

    public function test_bidang_administrasi_lain_tidak_dapat_mengubah_mengarsipkan_atau_memulihkan_aset_orang_lain(): void
    {
        $pencatat = $this->bidang();
        $lain = $this->bidang();
        $aset = $this->buatAset($pencatat);
        $arsip = $this->buatAset($pencatat, ['inventory_number' => 'INV-ARSIP', 'status' => Aset::STATUS_DIARSIPKAN]);

        $this->actingAs($lain)->get(route('dokumen-aset.aset.edit', $aset))->assertForbidden();
        $this->actingAs($lain)->patch(route('dokumen-aset.aset.archive', $aset))->assertForbidden();
        $this->actingAs($lain)->patch(route('dokumen-aset.aset.restore', $arsip))->assertForbidden();

        $this->assertSame(Aset::STATUS_TERCATAT, $aset->fresh()->status);
        $this->assertSame(Aset::STATUS_DIARSIPKAN, $arsip->fresh()->status);
    }

    public function test_daftar_hanya_untuk_role_berwenang(): void
    {
        foreach ([self::ROLE_BIDANG, self::ROLE_SEKRETARIS, self::ROLE_KETUA] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.aset.index'))
                ->assertOk();
        }

        $this->actingAs($this->userWithRole(self::ROLE_ANGGOTA))
            ->get(route('dokumen-aset.aset.index'))
            ->assertForbidden();
    }

    public function test_pengguna_belum_login_diarahkan_ke_halaman_login(): void
    {
        $aset = $this->buatAset($this->bidang());

        $this->get(route('dokumen-aset.aset.index'))->assertRedirect(route('login'));
        $this->get(route('dokumen-aset.aset.show', $aset))->assertRedirect(route('login'));
        $this->get(route('dokumen-aset.aset.rekap'))->assertRedirect(route('login'));
        $this->get(route('dokumen-aset.aset.label', $aset))->assertRedirect(route('login'));
        $this->get(route('dokumen-aset.aset.foto', $aset))->assertRedirect(route('login'));
    }

    // ---------- Arsipkan dan pulihkan ----------

    public function test_pencatat_dapat_mengarsipkan_aset_dan_data_tetap_tersimpan(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->patch(route('dokumen-aset.aset.archive', $aset))
            ->assertRedirect(route('dokumen-aset.aset.index'))
            ->assertSessionHas('success', 'Aset berhasil diarsipkan.');

        // Data tetap ada, hanya statusnya yang berubah
        $this->assertDatabaseHas('assets', [
            'id' => $aset->id,
            'name' => self::NAMA_PROYEKTOR,
            'status' => Aset::STATUS_DIARSIPKAN,
        ]);
        $this->assertDatabaseHas('asset_histories', [
            'asset_id' => $aset->id,
            'action' => RiwayatAset::ACTION_DIARSIPKAN,
            'description' => 'Aset diarsipkan',
        ]);
    }

    public function test_aset_diarsipkan_tidak_dapat_diubah_atau_diarsipkan_lagi(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang, ['status' => Aset::STATUS_DIARSIPKAN]);

        $this->actingAs($bidang)->get(route('dokumen-aset.aset.edit', $aset))->assertForbidden();

        $this->actingAs($bidang)
            ->put(route('dokumen-aset.aset.update', $aset), $this->payload(['name' => 'Diubah']))
            ->assertForbidden();

        $this->actingAs($bidang)->patch(route('dokumen-aset.aset.archive', $aset))->assertForbidden();

        $aset->refresh();
        $this->assertSame(Aset::STATUS_DIARSIPKAN, $aset->status);
        $this->assertSame(self::NAMA_PROYEKTOR, $aset->name);
    }

    public function test_pencatat_dapat_memulihkan_aset_dan_riwayat_mencatat_urutannya(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)->patch(route('dokumen-aset.aset.archive', $aset));

        $this->actingAs($bidang)
            ->patch(route('dokumen-aset.aset.restore', $aset))
            ->assertRedirect(route('dokumen-aset.aset.show', $aset))
            ->assertSessionHas('success', 'Aset berhasil dipulihkan.');

        $this->assertSame(Aset::STATUS_TERCATAT, $aset->fresh()->status);
        $this->assertSame(
            [RiwayatAset::ACTION_DICATAT, RiwayatAset::ACTION_DIARSIPKAN, RiwayatAset::ACTION_DIPULIHKAN],
            $this->aksiRiwayat($aset)
        );

        // Setelah dipulihkan, aset bisa diubah lagi
        $this->actingAs($bidang)->get(route('dokumen-aset.aset.edit', $aset))->assertOk();
    }

    public function test_aset_tercatat_tidak_dapat_dipulihkan(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)->patch(route('dokumen-aset.aset.restore', $aset))->assertForbidden();

        $this->assertSame([RiwayatAset::ACTION_DICATAT], $this->aksiRiwayat($aset));
    }

    public function test_tombol_aksi_di_detail_mengikuti_status_aset(): void
    {
        $bidang = $this->bidang();
        $tercatat = $this->buatAset($bidang);
        $arsip = $this->buatAset($bidang, ['inventory_number' => 'INV-ARSIP', 'status' => Aset::STATUS_DIARSIPKAN]);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.show', $tercatat))
            ->assertOk()
            ->assertSee(route('dokumen-aset.aset.edit', $tercatat), false)
            ->assertSee(route('dokumen-aset.aset.archive', $tercatat), false)
            ->assertSee(route('dokumen-aset.aset.label', $tercatat), false)
            ->assertDontSee(route('dokumen-aset.aset.restore', $tercatat), false);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.show', $arsip))
            ->assertOk()
            ->assertSee(route('dokumen-aset.aset.restore', $arsip), false)
            ->assertSee(route('dokumen-aset.aset.label', $arsip), false)
            ->assertDontSee(route('dokumen-aset.aset.edit', $arsip), false)
            ->assertDontSee(route('dokumen-aset.aset.archive', $arsip), false);
    }

    // ---------- Detail dan gambar ----------

    public function test_detail_aset_dapat_dibuka_pada_kedua_status(): void
    {
        $bidang = $this->bidang();
        $ketua = $this->userWithRole(self::ROLE_KETUA);

        $tercatat = $this->buatAset($bidang, ['inventory_number' => 'INV-A']);
        $arsip = $this->buatAset($bidang, ['inventory_number' => 'INV-B', 'status' => Aset::STATUS_DIARSIPKAN]);

        foreach ([$tercatat, $arsip] as $aset) {
            $this->actingAs($ketua)
                ->get(route('dokumen-aset.aset.show', $aset))
                ->assertOk()
                ->assertSee($aset->inventory_number)
                ->assertSee($aset->status);
        }

        // Ketua hanya melihat, tidak ada tombol ubah, arsipkan, atau pulihkan
        $this->actingAs($ketua)
            ->get(route('dokumen-aset.aset.show', $tercatat))
            ->assertDontSee(route('dokumen-aset.aset.edit', $tercatat), false)
            ->assertDontSee(route('dokumen-aset.aset.archive', $tercatat), false);
    }

    public function test_detail_menampilkan_harga_perolehan_dan_gambar(): void
    {
        $bidang = $this->bidang();

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'acquisition_price' => 1500000,
                'photo' => $this->gambar(),
            ]));

        $aset = Aset::firstOrFail();

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.show', $aset))
            ->assertOk()
            ->assertSee('Rp 1.500.000')
            ->assertSee(route('dokumen-aset.aset.foto', $aset), false);

        $tanpaHarga = $this->buatAset($bidang, ['inventory_number' => 'INV-KOSONG']);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.show', $tanpaHarga))
            ->assertDontSee('Rp ')
            ->assertDontSee(route('dokumen-aset.aset.foto', $tanpaHarga), false);
    }

    public function test_gambar_disajikan_lewat_rute_berhak_akses_untuk_kedua_status(): void
    {
        $bidang = $this->bidang();

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload(['photo' => $this->gambar()]));

        $aset = Aset::firstOrFail();

        foreach ([self::ROLE_BIDANG, self::ROLE_SEKRETARIS, self::ROLE_KETUA] as $slug) {
            $response = $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.aset.foto', $aset))
                ->assertOk();

            $this->assertStringStartsWith('image/', (string) $response->headers->get('content-type'));
        }

        $this->actingAs($this->userWithRole(self::ROLE_ANGGOTA))
            ->get(route('dokumen-aset.aset.foto', $aset))
            ->assertForbidden();

        // Aset yang diarsipkan tetap dapat dilihat gambarnya
        $aset->update(['status' => Aset::STATUS_DIARSIPKAN]);

        $this->actingAs($bidang)->get(route('dokumen-aset.aset.foto', $aset))->assertOk();
    }

    public function test_gambar_tidak_ditemukan_jika_aset_tidak_punya_gambar(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)->get(route('dokumen-aset.aset.foto', $aset))->assertNotFound();
    }

    // ---------- Daftar, pencarian, dan filter ----------

    public function test_daftar_menampilkan_tercatat_secara_bawaan_dan_diarsipkan_lewat_filter_status(): void
    {
        $bidang = $this->bidang();

        $this->buatAset($bidang, ['inventory_number' => 'INV-001', 'name' => self::NAMA_PROYEKTOR]);
        $this->buatAset($bidang, [
            'inventory_number' => 'INV-003',
            'name' => self::NAMA_LEMARI,
            'status' => Aset::STATUS_DIARSIPKAN,
        ]);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index'))
            ->assertOk()
            ->assertSee(self::NAMA_PROYEKTOR)
            ->assertDontSee(self::NAMA_LEMARI);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index', ['status' => Aset::STATUS_DIARSIPKAN]))
            ->assertOk()
            ->assertSee(self::NAMA_LEMARI)
            ->assertDontSee(self::NAMA_PROYEKTOR);
    }

    public function test_daftar_mendukung_pencarian_jenis_dan_kondisi(): void
    {
        $bidang = $this->bidang();

        $this->buatAset($bidang, ['inventory_number' => 'INV-001', 'name' => self::NAMA_PROYEKTOR]);
        $this->buatAset($bidang, [
            'inventory_number' => 'INV-002',
            'name' => self::NAMA_MEJA,
            'asset_type_id' => $this->jenisId('Digital'),
            'asset_condition_id' => $this->kondisiId('Rusak'),
        ]);

        $cases = [
            ['search' => 'Meja'],
            ['search' => 'INV-002'],
            ['asset_type_id' => $this->jenisId('Digital')],
            ['asset_condition_id' => $this->kondisiId('Rusak')],
        ];

        foreach ($cases as $filter) {
            $this->actingAs($bidang)
                ->get(route('dokumen-aset.aset.index', $filter))
                ->assertSee(self::NAMA_MEJA)
                ->assertDontSee(self::NAMA_PROYEKTOR);
        }
    }

    public function test_daftar_dapat_difilter_berdasarkan_tanggal_perolehan(): void
    {
        $bidang = $this->bidang();

        $this->buatAset($bidang, [
            'inventory_number' => 'INV-001',
            'name' => self::NAMA_PROYEKTOR,
            'acquired_at' => self::TANGGAL_PEROLEHAN,
        ]);
        $this->buatAset($bidang, ['inventory_number' => 'INV-002', 'name' => self::NAMA_MEJA, 'acquired_at' => '2025-06-01']);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index', ['tanggal_dari' => self::TANGGAL_AWAL_FILTER]))
            ->assertSee(self::NAMA_PROYEKTOR)
            ->assertDontSee(self::NAMA_MEJA);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index', ['tanggal_sampai' => '2025-12-31']))
            ->assertSee(self::NAMA_MEJA)
            ->assertDontSee(self::NAMA_PROYEKTOR);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index', ['tanggal_dari' => '2025-01-01', 'tanggal_sampai' => '2026-12-31']))
            ->assertSee(self::NAMA_PROYEKTOR)
            ->assertSee(self::NAMA_MEJA);
    }

    public function test_rentang_tanggal_tidak_valid_ditolak(): void
    {
        $bidang = $this->bidang();

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index', ['tanggal_dari' => '2026-02-01', 'tanggal_sampai' => self::TANGGAL_AWAL_FILTER]))
            ->assertSessionHasErrors('tanggal_sampai');

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index', ['tanggal_dari' => 'bukan-tanggal']))
            ->assertSessionHasErrors('tanggal_dari');
    }

    public function test_permintaan_fetch_hanya_mengembalikan_potongan_tabel(): void
    {
        $bidang = $this->bidang();
        $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('dokumen-aset.aset.index', ['search' => 'Proyektor']))
            ->assertOk()
            ->assertSee(self::NAMA_PROYEKTOR)
            ->assertDontSee('<html', false);
    }

    public function test_halaman_daftar_memuat_filter_tanggal_dan_tombol_rekap_excel(): void
    {
        $this->actingAs($this->bidang())
            ->get(route('dokumen-aset.aset.index'))
            ->assertOk()
            ->assertSee('name="tanggal_dari"', false)
            ->assertSee('name="tanggal_sampai"', false)
            ->assertSee('id="aset-rekap-link"', false)
            ->assertSee('Rekap Excel');
    }

    // ---------- Rekap Excel ----------

    public function test_rekap_mengunduh_berkas_excel_berisi_aset_tercatat(): void
    {
        $bidang = $this->bidang();
        $this->buatAset($bidang, ['inventory_number' => 'INV-001', 'name' => self::NAMA_PROYEKTOR, 'quantity' => 2]);
        $this->buatAset($bidang, [
            'inventory_number' => 'INV-003',
            'name' => self::NAMA_LEMARI,
            'status' => Aset::STATUS_DIARSIPKAN,
        ]);

        $response = $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.rekap'))
            ->assertOk();

        $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));

        // Byte pertama harus "PK" (berkas ZIP/XLSX), tanpa newline liar di depannya
        $this->assertStringStartsWith('PK', (string) $response->getContent());

        $xml = $this->isiSheetXlsx($response);

        $this->assertStringContainsString('REKAP ASET', $xml);
        $this->assertStringContainsString('Filter: Status Tercatat', $xml);
        $this->assertStringContainsString('Total: 1 aset', $xml);
        $this->assertStringContainsString('INV-001', $xml);
        $this->assertStringContainsString(self::NAMA_PROYEKTOR, $xml);
        $this->assertStringNotContainsString(self::NAMA_LEMARI, $xml);
    }

    public function test_rekap_mengikuti_filter_yang_dipilih(): void
    {
        $bidang = $this->bidang();

        $this->buatAset($bidang, [
            'inventory_number' => 'INV-001',
            'name' => self::NAMA_PROYEKTOR,
            'acquired_at' => self::TANGGAL_PEROLEHAN,
        ]);
        $this->buatAset($bidang, [
            'inventory_number' => 'INV-002',
            'name' => self::NAMA_MEJA,
            'asset_type_id' => $this->jenisId('Digital'),
            'asset_condition_id' => $this->kondisiId('Rusak'),
            'acquired_at' => '2025-06-01',
        ]);
        $this->buatAset($bidang, [
            'inventory_number' => 'INV-003',
            'name' => self::NAMA_LEMARI,
            'status' => Aset::STATUS_DIARSIPKAN,
            'acquired_at' => '2024-01-01',
        ]);

        $cases = [
            'status diarsipkan' => [['status' => Aset::STATUS_DIARSIPKAN], self::NAMA_LEMARI, [self::NAMA_PROYEKTOR, self::NAMA_MEJA]],
            'jenis' => [['asset_type_id' => $this->jenisId('Digital')], self::NAMA_MEJA, [self::NAMA_PROYEKTOR, self::NAMA_LEMARI]],
            'kondisi' => [['asset_condition_id' => $this->kondisiId('Rusak')], self::NAMA_MEJA, [self::NAMA_PROYEKTOR, self::NAMA_LEMARI]],
            'tanggal' => [['tanggal_dari' => self::TANGGAL_AWAL_FILTER], self::NAMA_PROYEKTOR, [self::NAMA_MEJA, self::NAMA_LEMARI]],
            'pencarian' => [['search' => 'Meja'], self::NAMA_MEJA, [self::NAMA_PROYEKTOR, self::NAMA_LEMARI]],
        ];

        foreach ($cases as $nama => [$filter, $harusAda, $tidakBoleh]) {
            $xml = $this->isiSheetXlsx(
                $this->actingAs($bidang)->get(route('dokumen-aset.aset.rekap', $filter))->assertOk()
            );

            $this->assertStringContainsString($harusAda, $xml, "Filter {$nama}: data yang dicari tidak ada di Excel.");
            $this->assertStringContainsString('Total: 1 aset', $xml, "Filter {$nama}: jumlah baris tidak sesuai.");

            foreach ($tidakBoleh as $namaLain) {
                $this->assertStringNotContainsString($namaLain, $xml, "Filter {$nama}: ada data yang seharusnya tidak ikut.");
            }
        }
    }

    public function test_rekap_memuat_semua_halaman_bukan_hanya_halaman_pertama(): void
    {
        $bidang = $this->bidang();

        for ($i = 1; $i <= 12; $i++) {
            $this->buatAset($bidang, ['inventory_number' => sprintf('INV-%03d', $i), 'name' => "Aset nomor {$i}"]);
        }

        $xml = $this->isiSheetXlsx(
            $this->actingAs($bidang)->get(route('dokumen-aset.aset.rekap'))->assertOk()
        );

        $this->assertStringContainsString('Total: 12 aset', $xml);
        $this->assertStringContainsString('Aset nomor 1<', $xml);
        $this->assertStringContainsString('Aset nomor 12<', $xml);
    }

    public function test_rekap_dapat_diunduh_role_berwenang_dan_ditolak_untuk_anggota(): void
    {
        $this->buatAset($this->bidang());

        foreach ([self::ROLE_BIDANG, self::ROLE_SEKRETARIS, self::ROLE_KETUA] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.aset.rekap'))
                ->assertOk();
        }

        $this->actingAs($this->userWithRole(self::ROLE_ANGGOTA))
            ->get(route('dokumen-aset.aset.rekap'))
            ->assertForbidden();
    }

    public function test_rekap_dengan_rentang_tanggal_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->bidang())
            ->get(route('dokumen-aset.aset.rekap', [
                'tanggal_dari' => '2026-02-01',
                'tanggal_sampai' => self::TANGGAL_AWAL_FILTER,
            ]))
            ->assertSessionHasErrors('tanggal_sampai');
    }

    // ---------- Label QR ----------

    public function test_label_qr_dapat_dibuka_pada_aset_tercatat_maupun_diarsipkan(): void
    {
        $bidang = $this->bidang();
        $tercatat = $this->buatAset($bidang);
        $arsip = $this->buatAset($bidang, ['inventory_number' => 'INV-ARSIP', 'status' => Aset::STATUS_DIARSIPKAN]);

        foreach ([$tercatat, $arsip] as $aset) {
            $this->actingAs($bidang)
                ->get(route('dokumen-aset.aset.label', $aset))
                ->assertOk()
                ->assertSee($aset->inventory_number)
                ->assertSee($aset->name)
                ->assertSee('PD Pemuda Persis')
                ->assertSee('id="label-qr"', false)
                ->assertSee('data:image/svg+xml;base64,', false)
                ->assertViewHas('qrSvg', fn ($qr) => str_contains((string) $qr, '<svg'));
        }
    }

    public function test_isi_qr_adalah_alamat_halaman_detail_aset(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $diharapkan = (string) QrCode::format('svg')
            ->size(180)
            ->margin(1)
            ->errorCorrection('M')
            ->generate(route('dokumen-aset.aset.show', $aset));

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.label', $aset))
            ->assertOk()
            ->assertViewHas('qrSvg', fn ($qr) => (string) $qr === $diharapkan);
    }

    public function test_label_ditolak_untuk_role_lain(): void
    {
        $aset = $this->buatAset($this->bidang());

        foreach ([self::ROLE_SEKRETARIS, self::ROLE_KETUA, self::ROLE_ANGGOTA] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.aset.label', $aset))
                ->assertForbidden();
        }
    }

    public function test_label_hanya_memuat_nama_organisasi_qr_kode_dan_nama_aset(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.label', $aset))
            ->assertOk()
            ->assertDontSee('Sumber QR')
            ->assertDontSee('alamat lokal')
            ->assertDontSee('Aset Tetap');
    }

    public function test_tombol_cetak_label_hanya_muncul_untuk_yang_berhak(): void
    {
        $bidang = $this->bidang();
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.show', $aset))
            ->assertSee('Cetak Label');

        foreach ([self::ROLE_SEKRETARIS, self::ROLE_KETUA] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.aset.show', $aset))
                ->assertDontSee('Cetak Label');
        }
    }
}
