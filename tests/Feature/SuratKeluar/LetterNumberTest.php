<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\Role;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterNumberSequence;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Tests\TestCase;

class LetterNumberTest extends TestCase
{
    use RefreshDatabase;

    private function createSekretaris(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $role = Role::where('slug', 'sekretaris')->firstOrFail();

        $user->roles()->attach($role->id, [
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    public function test_nomor_surat_format_i2_digenerate_saat_menyimpan_draf(): void
    {
        $sekretaris = $this->createSekretaris();

        $period = OrganizationalPeriod::create([
            'name' => 'Periode 2025-2027',
            'start_date' => '2025-01-01',
            'end_date' => '2027-12-31',
            'is_active' => true,
        ]);

        $type = LetterType::create([
            'code' => 'C.6',
            'name' => 'Undangan',
            'is_active' => true,
        ]);

        $dest = LetterDestinationCode::create([
            'code' => 'JJ',
            'name' => "Jajaran Jam'iyyah",
            'is_active' => true,
        ]);

        $this->actingAs($sekretaris)
            ->post(route('surat-keluar.draf.store'), [
                'letter_type_id' => $type->id,
                'letter_destination_code_id' => $dest->id,
                'letter_date' => '2026-09-24',
                'subject' => 'Undangan Tautsiqul Jamiyah',
                'recipient_name' => 'Ketua PC se-Kab. Bandung',
                'attachment' => '1 Lembar',
                'body' => 'Isi surat undangan.',
            ])
            ->assertRedirect();

        $letter = OutgoingLetter::firstOrFail();

        $this->assertSame('draft', $letter->status);
        $this->assertSame($period->id, $letter->organizational_period_id);
        $this->assertSame(1, $letter->sequence_number);
        $this->assertSame('001/I.2/JJ-C.6/IX/2026', $letter->letter_number);
        $this->assertSame('001/I.2/JJ-C.6/IX/2026', $letter->variables_data['nomor_surat'] ?? null);
    }

    public function test_kode_tujuan_wajib_dipilih_saat_membuat_draf(): void
    {
        $sekretaris = $this->createSekretaris();

        OrganizationalPeriod::create([
            'name' => 'Periode 2025-2027',
            'start_date' => '2025-01-01',
            'end_date' => '2027-12-31',
            'is_active' => true,
        ]);

        $type = LetterType::create([
            'code' => 'C.6',
            'name' => 'Undangan',
            'is_active' => true,
        ]);

        $this->actingAs($sekretaris)
            ->post(route('surat-keluar.draf.store'), [
                'letter_type_id' => $type->id,
                'letter_date' => '2026-09-24',
                'subject' => 'Undangan Tanpa Kode Tujuan',
                'recipient_name' => 'Ketua PC',
                'body' => 'Isi surat.',
            ])
            ->assertSessionHasErrors('letter_destination_code_id');
    }

    public function test_edit_draf_dan_submit_tidak_mengubah_nomor_urut_yang_sudah_ada(): void
    {
        $sekretaris = $this->createSekretaris();

        OrganizationalPeriod::create([
            'name' => 'Periode 2025-2027',
            'start_date' => '2025-01-01',
            'end_date' => '2027-12-31',
            'is_active' => true,
        ]);

        $typeUndangan = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);
        $typeTugas = LetterType::create(['code' => 'C.2', 'name' => 'Tugas', 'is_active' => true]);
        $destJJ = LetterDestinationCode::create(['code' => 'JJ', 'name' => 'Jajaran Jamiyyah', 'is_active' => true]);
        $destPP = LetterDestinationCode::create(['code' => 'PP', 'name' => 'PP Persis', 'is_active' => true]);

        $this->actingAs($sekretaris)->post(route('surat-keluar.draf.store'), [
            'letter_type_id' => $typeUndangan->id,
            'letter_destination_code_id' => $destJJ->id,
            'letter_date' => '2026-09-24',
            'subject' => 'Undangan Awal',
            'recipient_name' => 'PC',
            'body' => 'Isi awal.',
        ]);

        $letter = OutgoingLetter::firstOrFail();
        $this->assertSame('001/I.2/JJ-C.6/IX/2026', $letter->letter_number);

        // Edit jenis, tujuan, dan tanggal draf: nomor urut tetap 001, format ikut menyesuaikan
        $this->actingAs($sekretaris)
            ->put(route('surat-keluar.draf.update', $letter), [
                'letter_type_id' => $typeTugas->id,
                'letter_destination_code_id' => $destPP->id,
                'letter_date' => '2026-12-12',
                'subject' => 'Surat Tugas Revisi',
                'recipient_name' => 'PP Persis',
                'body' => 'Isi baru.',
            ])
            ->assertRedirect(route('surat-keluar.draf.show', $letter));

        $letter->refresh();
        $this->assertSame(1, $letter->sequence_number);
        $this->assertSame('001/I.2/PP-C.2/XII/2026', $letter->letter_number);
        $this->assertSame('001/I.2/PP-C.2/XII/2026', $letter->variables_data['nomor_surat'] ?? null);

        // Ajukan draf: tidak mengambil nomor urut baru lagi
        $this->actingAs($sekretaris)
            ->patch(route('surat-keluar.draf.submit', $letter))
            ->assertRedirect(route('surat-keluar.draf.show', $letter));

        $letter->refresh();
        $this->assertSame('pending_approval', $letter->status);
        $this->assertSame(1, $letter->sequence_number);
        $this->assertSame('001/I.2/PP-C.2/XII/2026', $letter->letter_number);
    }

    public function test_nomor_lanjut_lintas_tahun_dalam_satu_periode_dan_reset_saat_ganti_periode(): void
    {
        $sekretaris = $this->createSekretaris();

        $period1 = OrganizationalPeriod::create([
            'name' => 'Periode 2025-2027',
            'start_date' => '2025-01-01',
            'end_date' => '2027-12-31',
            'is_active' => true,
        ]);

        $period2 = OrganizationalPeriod::create([
            'name' => 'Periode 2027-2030',
            'start_date' => '2027-06-01',
            'end_date' => '2030-06-01',
            'is_active' => false,
        ]);

        $type = LetterType::create(['code' => 'C.3', 'name' => 'Edaran', 'is_active' => true]);
        $dest = LetterDestinationCode::create(['code' => 'JJ', 'name' => 'Jajaran Jamiyyah', 'is_active' => true]);

        // Surat 1 (tahun 2025, periode 1) -> 001
        $this->actingAs($sekretaris)->post(route('surat-keluar.draf.store'), [
            'letter_type_id' => $type->id,
            'letter_destination_code_id' => $dest->id,
            'letter_date' => '2025-11-10',
            'subject' => 'Surat Tahun 2025',
            'recipient_name' => 'PC',
            'body' => 'Isi 1.',
        ]);

        // Surat 2 (tahun 2026, masih periode 1) -> harus lanjut 002, tidak reset karena ganti tahun
        $this->actingAs($sekretaris)->post(route('surat-keluar.draf.store'), [
            'letter_type_id' => $type->id,
            'letter_destination_code_id' => $dest->id,
            'letter_date' => '2026-01-05',
            'subject' => 'Surat Tahun 2026',
            'recipient_name' => 'PC',
            'body' => 'Isi 2.',
        ]);

        $letters = OutgoingLetter::orderBy('id')->get();
        $this->assertSame('001/I.2/JJ-C.3/XI/2025', $letters[0]->letter_number);
        $this->assertSame('002/I.2/JJ-C.3/I/2026', $letters[1]->letter_number);

        // Aktifkan periode baru -> nomor harus reset ke 001
        $period2->activate($sekretaris);

        $this->actingAs($sekretaris)->post(route('surat-keluar.draf.store'), [
            'letter_type_id' => $type->id,
            'letter_destination_code_id' => $dest->id,
            'letter_date' => '2027-06-15',
            'subject' => 'Surat Periode Baru',
            'recipient_name' => 'PC',
            'body' => 'Isi 3.',
        ]);

        $newPeriodLetter = OutgoingLetter::orderByDesc('id')->firstOrFail();
        $this->assertSame($period2->id, $newPeriodLetter->organizational_period_id);
        $this->assertSame(1, $newPeriodLetter->sequence_number);
        $this->assertSame('001/I.2/JJ-C.3/VI/2027', $newPeriodLetter->letter_number);

        // Cek langsung sequence di level model tetap berurutan per periode
        $this->assertSame(3, LetterNumberSequence::nextNumber($period1->id));
        $this->assertSame(2, LetterNumberSequence::nextNumber($period2->id));
    }
}
