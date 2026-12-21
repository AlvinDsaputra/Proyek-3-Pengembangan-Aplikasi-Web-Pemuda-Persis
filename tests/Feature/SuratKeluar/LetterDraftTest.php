<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\Role;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Aturan draf surat keluar: FR-01, BR-04, AC-02, dan AC-17. */
class LetterDraftTest extends TestCase
{
    use RefreshDatabase;

    private const NOMOR_AWAL = '007/I.2/JJ-C.6/XII/2026';

    private OrganizationalPeriod $period;

    private LetterType $type;

    private LetterDestinationCode $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->period = OrganizationalPeriod::create([
            'name'       => 'Periode 2025-2027',
            'start_date' => '2025-01-01',
            'end_date'   => '2027-12-31',
            'is_active'  => true,
        ]);
        $this->type = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);
        $this->destination = LetterDestinationCode::create(['code' => 'JJ', 'name' => 'Jajaran Jamiyyah', 'is_active' => true]);
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $user->roles()->attach(Role::where('slug', $slug)->firstOrFail()->id, [
            'period_id'   => $this->period->id,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function createLetter(User $owner, string $status = 'draft'): OutgoingLetter
    {
        return OutgoingLetter::create([
            'organizational_period_id'   => $this->period->id,
            'letter_type_id'             => $this->type->id,
            'letter_destination_code_id' => $this->destination->id,
            'created_by'                 => $owner->id,
            'sequence_number'            => 7,
            'letter_number'              => self::NOMOR_AWAL,
            'letter_date'                => '2026-12-14',
            'subject'                    => 'Perihal Asli',
            'recipient_name'             => 'Ketua PC',
            'body'                       => 'Isi asli.',
            'status'                     => $status,
        ]);
    }

    /** Isian lengkap dan valid, supaya penolakan pasti berasal dari aturan yang sedang diuji. */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'letter_type_id'             => $this->type->id,
            'letter_destination_code_id' => $this->destination->id,
            'letter_date'                => '2026-12-14',
            'subject'                    => 'Perihal Diubah',
            'recipient_name'             => 'Ketua PC',
            'body'                       => 'Isi diubah.',
        ], $overrides);
    }

    public static function kolomWajib(): array
    {
        return [
            'jenis surat'   => ['letter_type_id'],
            'kode tujuan'   => ['letter_destination_code_id'],
            'tanggal surat' => ['letter_date'],
            'perihal'       => ['subject'],
            'pihak tujuan'  => ['recipient_name'],
        ];
    }

    #[DataProvider('kolomWajib')]
    public function test_draf_ditolak_jika_kolom_wajib_kosong(string $field): void
    {
        $this->actingAs($this->userWithRole('sekretaris'))
            ->post(route('surat-keluar.draf.store'), $this->validPayload([$field => '']))
            ->assertSessionHasErrors($field);

        $this->assertSame(0, OutgoingLetter::count());
    }

    public static function statusTerkunci(): array
    {
        return [
            'menunggu persetujuan' => ['pending_approval'],
            'disetujui'            => ['approved'],
        ];
    }

    #[DataProvider('statusTerkunci')]
    public function test_surat_yang_sudah_diajukan_atau_disetujui_terkunci(string $status): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->createLetter($sekretaris, $status);

        $this->actingAs($sekretaris)
            ->get(route('surat-keluar.draf.edit', $letter))
            ->assertForbidden();
        $this->actingAs($sekretaris)
            ->put(route('surat-keluar.draf.update', $letter), $this->validPayload())
            ->assertForbidden();
        $this->actingAs($sekretaris)
            ->patch(route('surat-keluar.draf.submit', $letter))
            ->assertForbidden();
        $this->actingAs($sekretaris)
            ->delete(route('surat-keluar.draf.destroy', $letter))
            ->assertForbidden();

        $letter->refresh();
        $this->assertSame('Perihal Asli', $letter->subject);
        $this->assertSame($status, $letter->status);
        $this->assertSame(self::NOMOR_AWAL, $letter->letter_number);
    }

    public function test_nomor_surat_tidak_dapat_diubah_manual_lewat_form_edit(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->createLetter($sekretaris);

        $this->actingAs($sekretaris)
            ->put(route('surat-keluar.draf.update', $letter), $this->validPayload([
                'letter_number'   => '999/PALSU',
                'sequence_number' => 999,
                'status'          => 'approved',
            ]))
            ->assertRedirect(route('surat-keluar.draf.show', $letter));

        $letter->refresh();
        $this->assertSame('Perihal Diubah', $letter->subject);
        $this->assertSame(7, $letter->sequence_number);
        $this->assertSame(self::NOMOR_AWAL, $letter->letter_number);
        $this->assertSame('draft', $letter->status);
    }

    public function test_sekretaris_dapat_menghapus_draf_miliknya(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->createLetter($sekretaris);

        $this->actingAs($sekretaris)
            ->delete(route('surat-keluar.draf.destroy', $letter))
            ->assertRedirect(route('surat-keluar.draf.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($letter);
    }

    public function test_surat_perlu_revisi_dapat_diedit_tetapi_tidak_dapat_dihapus(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->createLetter($sekretaris, 'revision_needed');

        $this->actingAs($sekretaris)
            ->delete(route('surat-keluar.draf.destroy', $letter))
            ->assertForbidden();
        $this->actingAs($sekretaris)
            ->put(route('surat-keluar.draf.update', $letter), $this->validPayload())
            ->assertRedirect(route('surat-keluar.draf.show', $letter));

        $letter->refresh();
        $this->assertSame('Perihal Diubah', $letter->subject);
        $this->assertSame(self::NOMOR_AWAL, $letter->letter_number);
    }

    public function test_sekretaris_tidak_dapat_mengubah_draf_milik_orang_lain(): void
    {
        $letter = $this->createLetter($this->userWithRole('sekretaris'));
        $sekretarisLain = $this->userWithRole('sekretaris');

        $this->actingAs($sekretarisLain)
            ->get(route('surat-keluar.draf.edit', $letter))
            ->assertForbidden();
        $this->actingAs($sekretarisLain)
            ->put(route('surat-keluar.draf.update', $letter), $this->validPayload())
            ->assertForbidden();
        $this->actingAs($sekretarisLain)
            ->patch(route('surat-keluar.draf.submit', $letter))
            ->assertForbidden();
        $this->actingAs($sekretarisLain)
            ->delete(route('surat-keluar.draf.destroy', $letter))
            ->assertForbidden();

        $letter->refresh();
        $this->assertSame('Perihal Asli', $letter->subject);
        $this->assertSame('draft', $letter->status);
    }

    public static function roleSelainSekretaris(): array
    {
        return [
            'ketua'               => ['ketua'],
            'bidang administrasi' => ['bidang_administrasi'],
            'admin'               => ['superadmin'],
            'anggota'             => ['anggota'],
        ];
    }

    #[DataProvider('roleSelainSekretaris')]
    public function test_role_selain_sekretaris_tidak_dapat_membuat_draf(string $role): void
    {
        $user = $this->userWithRole($role);

        $this->actingAs($user)
            ->get(route('surat-keluar.draf.create'))
            ->assertForbidden();
        $this->actingAs($user)
            ->post(route('surat-keluar.draf.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertSame(0, OutgoingLetter::count());
    }
}
