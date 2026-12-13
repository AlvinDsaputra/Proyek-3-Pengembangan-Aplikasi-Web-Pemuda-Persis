<?php

namespace Tests\Feature\DokumenAset;

use App\Models\User;
use Database\Seeders\AsetSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\DokumenAset\Models\AssetCondition;
use Modules\DokumenAset\Models\AssetType;
use Modules\DokumenAset\Models\Aset;
use Modules\DokumenAset\Models\RiwayatAset;
use Tests\TestCase;

class AssetManagementTest extends TestCase
{
    use RefreshDatabase;

    private const ROLE_BIDANG = 'bidang_administrasi';
    private const ROLE_SEKRETARIS = 'sekretaris';
    private const ROLE_KETUA = 'ketua';
    private const ROLE_ANGGOTA = 'anggota';

    // Konstanta nama aset untuk menghindari duplikasi string.
    private const ASSET_PROYEKTOR = 'Proyektor Epson';
    private const ASSET_PAPAN_TULIS = 'Papan Tulis Putih';
    private const ASSET_LEMARI_ARSIP = 'Lemari Arsip Lama';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(AsetSeeder::class);
    }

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
            'name' => self::ASSET_PROYEKTOR,
            'asset_type_id' => AssetType::orderBy('id')->value('id'),
            'asset_condition_id' => AssetCondition::orderBy('id')->value('id'),
            'acquired_at' => '2026-01-10',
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

    // ---------- Catat aset ----------

    public function test_bidang_administrasi_dapat_mencatat_aset(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);

        $response = $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload());

        $aset = Aset::where('inventory_number', 'INV-001')->firstOrFail();

        $response->assertRedirect(route('dokumen-aset.aset.show', $aset));
        $this->assertSame(Aset::STATUS_TERCATAT, $aset->status);
        $this->assertSame($bidang->id, (int) $aset->created_by);

        $this->assertDatabaseHas('asset_histories', [
            'asset_id' => $aset->id,
            'actor_id' => $bidang->id,
            'action' => RiwayatAset::ACTION_DICATAT,
        ]);
    }

    public function test_catat_aset_ditolak_jika_isian_wajib_kosong(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);

        $this->actingAs($bidang)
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

    public function test_jumlah_boleh_nol_atau_kosong_tetapi_tidak_boleh_negatif(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'inventory_number' => 'INV-NOL',
                'quantity' => 0,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'inventory_number' => 'INV-KOSONG',
                'quantity' => null,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'inventory_number' => 'INV-NEGATIF',
                'quantity' => -1,
            ]))
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('assets', [
            'inventory_number' => 'INV-NOL',
            'quantity' => 0,
        ]);

        $this->assertDatabaseHas('assets', [
            'inventory_number' => 'INV-KOSONG',
            'quantity' => null,
        ]);

        $this->assertDatabaseMissing('assets', [
            'inventory_number' => 'INV-NEGATIF',
        ]);
    }

    public function test_tanggal_perolehan_tidak_boleh_di_masa_depan(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'acquired_at' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('acquired_at');
    }

    public function test_nomor_inventaris_yang_sudah_dipakai_aset_aktif_ditolak(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->post(route('dokumen-aset.aset.store'), $this->payload([
                'name' => 'Aset Lain',
            ]))
            ->assertSessionHasErrors('inventory_number');

        $this->assertDatabaseCount('assets', 1);
    }

    // ---------- Ubah aset ----------

    public function test_pencatat_dapat_mengubah_aset_dan_status_menjadi_diperbarui(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $aset = $this->buatAset($bidang);
        $rusak = AssetCondition::where('name', 'Rusak')->firstOrFail();

        $this->actingAs($bidang)
            ->put(route('dokumen-aset.aset.update', $aset), $this->payload([
                'asset_condition_id' => $rusak->id,
                'quantity' => 5,
            ]))
            ->assertRedirect(route('dokumen-aset.aset.show', $aset))
            ->assertSessionHas('success');

        $aset->refresh();

        $this->assertSame(Aset::STATUS_DIPERBARUI, $aset->status);
        $this->assertSame(5, $aset->quantity);

        $riwayat = RiwayatAset::where('asset_id', $aset->id)
            ->where('action', RiwayatAset::ACTION_DIPERBARUI)
            ->firstOrFail();

        $this->assertStringContainsString('Kondisi', $riwayat->description);
        $this->assertStringContainsString('Jumlah', $riwayat->description);
        $this->assertSame($bidang->id, (int) $riwayat->actor_id);
    }

    public function test_ubah_tanpa_perubahan_tidak_mengubah_status_dan_tidak_membuat_riwayat(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $aset = $this->buatAset($bidang);
        $jumlahRiwayat = RiwayatAset::where('asset_id', $aset->id)->count();

        $this->actingAs($bidang)
            ->put(route('dokumen-aset.aset.update', $aset), $this->payload())
            ->assertRedirect(route('dokumen-aset.aset.show', $aset))
            ->assertSessionHas('info');

        $this->assertSame(Aset::STATUS_TERCATAT, $aset->fresh()->status);

        $this->assertSame(
            $jumlahRiwayat,
            RiwayatAset::where('asset_id', $aset->id)->count()
        );
    }

    // ---------- Hak akses ----------

    public function test_sekretaris_dan_ketua_tidak_dapat_mencatat_mengubah_atau_menghapus(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $aset = $this->buatAset($bidang);

        foreach ([self::ROLE_SEKRETARIS, self::ROLE_KETUA] as $slug) {
            $user = $this->userWithRole($slug);

            $this->actingAs($user)
                ->post(route('dokumen-aset.aset.store'), $this->payload([
                    'inventory_number' => 'INV-X',
                ]))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('dokumen-aset.aset.edit', $aset))
                ->assertForbidden();

            $this->actingAs($user)
                ->put(route('dokumen-aset.aset.update', $aset), $this->payload([
                    'name' => 'Diubah',
                ]))
                ->assertForbidden();

            $this->actingAs($user)
                ->delete(route('dokumen-aset.aset.destroy', $aset))
                ->assertForbidden();
        }

        $aset->refresh();

        $this->assertSame(Aset::STATUS_TERCATAT, $aset->status);
        $this->assertSame(self::ASSET_PROYEKTOR, $aset->name);

        $this->assertDatabaseMissing('assets', [
            'inventory_number' => 'INV-X',
        ]);
    }

    public function test_bidang_administrasi_lain_tidak_dapat_mengubah_atau_menghapus_aset_orang_lain(): void
    {
        $pencatat = $this->userWithRole(self::ROLE_BIDANG);
        $lain = $this->userWithRole(self::ROLE_BIDANG);
        $aset = $this->buatAset($pencatat);

        $this->actingAs($lain)
            ->get(route('dokumen-aset.aset.edit', $aset))
            ->assertForbidden();

        $this->actingAs($lain)
            ->delete(route('dokumen-aset.aset.destroy', $aset))
            ->assertForbidden();

        $this->assertSame(Aset::STATUS_TERCATAT, $aset->fresh()->status);
    }

    public function test_daftar_dan_rekap_hanya_untuk_role_berwenang(): void
    {
        foreach ([self::ROLE_BIDANG, self::ROLE_SEKRETARIS, self::ROLE_KETUA] as $slug) {
            $user = $this->userWithRole($slug);

            $this->actingAs($user)->get(route('dokumen-aset.aset.index'))->assertOk();
            $this->actingAs($user)->get(route('dokumen-aset.aset.rekap'))->assertOk();
        }

        $anggota = $this->userWithRole(self::ROLE_ANGGOTA);

        $this->actingAs($anggota)->get(route('dokumen-aset.aset.index'))->assertForbidden();
        $this->actingAs($anggota)->get(route('dokumen-aset.aset.rekap'))->assertForbidden();
    }

    public function test_pengguna_belum_login_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('dokumen-aset.aset.index'))
            ->assertRedirect(route('login'));
    }

    // ---------- Hapus (soft delete) ----------

    public function test_pencatat_dapat_menghapus_aset_dengan_soft_delete(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->delete(route('dokumen-aset.aset.destroy', $aset))
            ->assertRedirect(route('dokumen-aset.aset.index'));

        // Data tetap ada, hanya statusnya yang berubah.
        $this->assertDatabaseHas('assets', [
            'id' => $aset->id,
            'status' => Aset::STATUS_DIHAPUS,
        ]);

        $this->assertDatabaseHas('asset_histories', [
            'asset_id' => $aset->id,
            'action' => RiwayatAset::ACTION_DIHAPUS,
        ]);
    }

    public function test_aset_yang_sudah_dihapus_tidak_dapat_diubah_dihapus_lagi_atau_dipulihkan(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $aset = $this->buatAset($bidang, [
            'status' => Aset::STATUS_DIHAPUS,
        ]);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.edit', $aset))
            ->assertForbidden();

        $this->actingAs($bidang)
            ->put(route('dokumen-aset.aset.update', $aset), $this->payload([
                'name' => 'Dipulihkan',
            ]))
            ->assertForbidden();

        $this->actingAs($bidang)
            ->delete(route('dokumen-aset.aset.destroy', $aset))
            ->assertForbidden();

        $aset->refresh();

        $this->assertSame(Aset::STATUS_DIHAPUS, $aset->status);
        $this->assertSame(self::ASSET_PROYEKTOR, $aset->name);
    }

    public function test_detail_aset_dapat_dibuka_pada_semua_status(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $ketua = $this->userWithRole(self::ROLE_KETUA);

        $tercatat = $this->buatAset($bidang, [
            'inventory_number' => 'INV-A',
        ]);

        $diperbarui = $this->buatAset($bidang, [
            'inventory_number' => 'INV-B',
            'status' => Aset::STATUS_DIPERBARUI,
        ]);

        $dihapus = $this->buatAset($bidang, [
            'inventory_number' => 'INV-C',
            'status' => Aset::STATUS_DIHAPUS,
        ]);

        foreach ([$tercatat, $diperbarui, $dihapus] as $aset) {
            $this->actingAs($ketua)
                ->get(route('dokumen-aset.aset.show', $aset))
                ->assertOk()
                ->assertSee($aset->inventory_number);
        }

        $this->actingAs($ketua)
            ->get(route('dokumen-aset.aset.show', $dihapus))
            ->assertSee('sudah dihapus');
    }

    // ---------- Daftar, pencarian, dan filter ----------

    public function test_daftar_menyembunyikan_aset_dihapus_dan_mendukung_pencarian_dan_filter(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $rusak = AssetCondition::where('name', 'Rusak')->firstOrFail();

        $this->buatAset($bidang, [
            'inventory_number' => 'INV-001',
            'name' => self::ASSET_PROYEKTOR,
        ]);

        $this->buatAset($bidang, [
            'inventory_number' => 'INV-002',
            'name' => self::ASSET_PAPAN_TULIS,
            'asset_condition_id' => $rusak->id,
        ]);

        $this->buatAset($bidang, [
            'inventory_number' => 'INV-003',
            'name' => self::ASSET_LEMARI_ARSIP,
            'status' => Aset::STATUS_DIHAPUS,
        ]);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index'))
            ->assertOk()
            ->assertSee(self::ASSET_PROYEKTOR)
            ->assertSee(self::ASSET_PAPAN_TULIS)
            ->assertDontSee(self::ASSET_LEMARI_ARSIP);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index', [
                'search' => 'Papan',
            ]))
            ->assertSee(self::ASSET_PAPAN_TULIS)
            ->assertDontSee(self::ASSET_PROYEKTOR);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.index', [
                'asset_condition_id' => $rusak->id,
            ]))
            ->assertSee(self::ASSET_PAPAN_TULIS)
            ->assertDontSee(self::ASSET_PROYEKTOR);
    }

    public function test_permintaan_fetch_hanya_mengembalikan_potongan_tabel(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->get(route('dokumen-aset.aset.index', [
                'search' => 'Proyektor',
            ]))
            ->assertOk()
            ->assertSee(self::ASSET_PROYEKTOR)
            ->assertDontSee('<html', false);
    }

    // ---------- Rekap ----------

    public function test_rekap_menampilkan_aset_dihapus_hanya_jika_difilter_status_sudah_dihapus(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);

        $this->buatAset($bidang, [
            'inventory_number' => 'INV-001',
            'name' => self::ASSET_PROYEKTOR,
        ]);

        $this->buatAset($bidang, [
            'inventory_number' => 'INV-003',
            'name' => self::ASSET_LEMARI_ARSIP,
            'status' => Aset::STATUS_DIHAPUS,
        ]);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.rekap'))
            ->assertOk()
            ->assertSee(self::ASSET_PROYEKTOR)
            ->assertDontSee(self::ASSET_LEMARI_ARSIP);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.rekap', [
                'status' => Aset::STATUS_DIHAPUS,
            ]))
            ->assertOk()
            ->assertSee(self::ASSET_LEMARI_ARSIP)
            ->assertDontSee(self::ASSET_PROYEKTOR);
    }

    public function test_rekap_dapat_difilter_berdasarkan_periode_tanggal_perolehan(): void
    {
        $ketua = $this->userWithRole(self::ROLE_KETUA);
        $bidang = $this->userWithRole(self::ROLE_BIDANG);

        $this->buatAset($bidang, [
            'inventory_number' => 'INV-001',
            'name' => self::ASSET_PROYEKTOR,
            'acquired_at' => '2026-01-10',
        ]);

        $this->buatAset($bidang, [
            'inventory_number' => 'INV-002',
            'name' => self::ASSET_PAPAN_TULIS,
            'acquired_at' => '2025-06-01',
        ]);

        $this->actingAs($ketua)
            ->get(route('dokumen-aset.aset.rekap', [
                'tanggal_dari' => '2026-01-01',
            ]))
            ->assertSee(self::ASSET_PROYEKTOR)
            ->assertDontSee(self::ASSET_PAPAN_TULIS);

        $this->actingAs($ketua)
            ->get(route('dokumen-aset.aset.rekap', [
                'tanggal_dari' => '2026-02-01',
                'tanggal_sampai' => '2026-01-01',
            ]))
            ->assertSessionHasErrors('tanggal_sampai');
    }

        // ---------- Label QR ----------

    public function test_bidang_administrasi_dapat_membuka_label_qr_aset(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.label', $aset))
            ->assertOk()
            ->assertSee('INV-001')
            ->assertSee('Proyektor Epson')
            ->assertSee('id="label-qr"', false)
            ->assertViewHas('qrSvg', fn ($qr) => str_contains((string) $qr, '<svg'));
    }

    public function test_label_qr_ditolak_untuk_role_lain_dan_aset_yang_sudah_dihapus(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $aset = $this->buatAset($bidang);
        $dihapus = $this->buatAset($bidang, [
            'inventory_number' => 'INV-DEL',
            'status' => Aset::STATUS_DIHAPUS,
        ]);

        foreach ([self::ROLE_SEKRETARIS, self::ROLE_KETUA, self::ROLE_ANGGOTA] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.aset.label', $aset))
                ->assertForbidden();
        }

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.label', $dihapus))
            ->assertForbidden();
    }

    public function test_tombol_cetak_label_hanya_muncul_untuk_yang_berhak(): void
    {
        $bidang = $this->userWithRole(self::ROLE_BIDANG);
        $ketua = $this->userWithRole(self::ROLE_KETUA);
        $aset = $this->buatAset($bidang);

        $this->actingAs($bidang)
            ->get(route('dokumen-aset.aset.show', $aset))
            ->assertSee('Cetak Label');

        $this->actingAs($ketua)
            ->get(route('dokumen-aset.aset.show', $aset))
            ->assertDontSee('Cetak Label');
    }

}
