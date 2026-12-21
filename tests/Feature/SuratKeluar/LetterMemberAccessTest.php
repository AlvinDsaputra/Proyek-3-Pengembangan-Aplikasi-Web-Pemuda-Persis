<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\OrganizationalPeriodSeeder;
use Database\Seeders\ProvincialBranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\Role;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Tests\TestCase;

class LetterMemberAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProvincialBranchSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(OrganizationalPeriodSeeder::class);
    }

    private function createUserWithRole(string $roleSlug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user->roles()->attach($role->id, [
            'period_id'   => OrganizationalPeriod::active()?->id,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function createApprovedLetter(): OutgoingLetter
    {
        $type = LetterType::firstOrCreate(['code' => 'C.6'], ['name' => 'Undangan', 'is_active' => true]);
        $destination = LetterDestinationCode::firstOrCreate(
            ['code' => 'JJ'],
            ['name' => 'Jajaran Jamiyyah', 'is_active' => true]
        );

        return OutgoingLetter::create([
            'organizational_period_id'   => OrganizationalPeriod::active()->id,
            'letter_type_id'             => $type->id,
            'letter_destination_code_id' => $destination->id,
            'created_by'                 => $this->createUserWithRole('sekretaris')->id,
            'sequence_number'            => 12,
            'letter_number'              => '012/I.2/JJ-C.6/XII/2026',
            'letter_date'                => '2026-12-14',
            'subject'                    => 'Undangan Rapat Pleno PD',
            'recipient_name'             => 'Seluruh PC Pemuda Persis Kab. Bandung',
            'body'                       => 'Dengan hormat, kami mengundang seluruh pimpinan cabang.',
            'status'                     => 'approved',
        ]);
    }

    public function test_anggota_ditolak_membuka_surat_lewat_url(): void
    {
        $letter = $this->createApprovedLetter();
        $anggota = $this->createUserWithRole('anggota');

        $urls = [
            route('surat-keluar.draf.index'),
            route('surat-keluar.draf.show', $letter),
            route('surat-keluar.draf.preview', $letter),
            route('surat-keluar.draf.pdf', $letter),
            route('surat-keluar.draf.docx', $letter),
            route('surat-keluar.persetujuan.show', $letter),
        ];

        foreach ($urls as $url) {
            $status = $this->actingAs($anggota)->get($url)->getStatusCode();
            $this->assertSame(403, $status, "Anggota seharusnya ditolak membuka {$url}");
        }
    }

    public function test_ketua_tetap_dapat_membuka_surat_yang_sama(): void
    {
        $letter = $this->createApprovedLetter();

        $this->actingAs($this->createUserWithRole('ketua'))
            ->get(route('surat-keluar.draf.show', $letter))
            ->assertOk()
            ->assertSee('Undangan Rapat Pleno PD');
    }

    public function test_menu_surat_keluar_tidak_tampil_untuk_anggota(): void
    {
        $this->actingAs($this->createUserWithRole('anggota'))
            ->view('layouts.navigation')
            ->assertDontSee('Surat Keluar')
            ->assertSee('Kegiatan');
    }
}
