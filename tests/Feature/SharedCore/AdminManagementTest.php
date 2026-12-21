<?php

namespace Tests\Feature\SharedCore;

use App\Models\User;
use Database\Seeders\OrganizationalPeriodSeeder;
use Database\Seeders\ProvincialBranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\OrganizationProfile;
use Modules\SharedCore\Models\ProvincialBranch;
use Modules\SharedCore\Models\Role;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProvincialBranchSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(OrganizationalPeriodSeeder::class);
    }

    private function createUserWithRole(string $roleSlug, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'is_active' => true,
        ], $attributes));

        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id, [
            'period_id'   => OrganizationalPeriod::active()?->id,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    public function test_non_admin_roles_are_forbidden_from_admin_management_routes(): void
    {
        foreach (['sekretaris', 'ketua', 'bidang_administrasi', 'anggota'] as $slug) {
            $user = $this->createUserWithRole($slug);

            $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.users.create'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.periods.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.org-profile.edit'))->assertForbidden();
        }
    }

    public function test_admin_can_create_edit_and_toggle_user_accounts_with_npa_and_roles(): void
    {
        $admin = $this->createUserWithRole('superadmin');
        $branchCode = ProvincialBranch::query()->value('code');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name'                  => 'Pengurus Baru',
                'email'                 => 'pengurus.baru@example.com',
                'npa'                   => '01.02.999',
                'asal_pc_code'          => $branchCode,
                'roles'                 => ['sekretaris', 'anggota'],
                'password'              => 'Password123!',
                'password_confirmation' => 'Password123!',
                'is_active'             => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $created = User::where('email', 'pengurus.baru@example.com')->firstOrFail();
        $this->assertSame('01.02.999', $created->npa);
        $this->assertTrue($created->hasRole('sekretaris'));
        $this->assertTrue($created->hasRole('anggota'));
        $this->assertTrue($created->is_active);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $created), [
                'name'         => 'Pengurus Diubah',
                'email'        => 'pengurus.baru@example.com',
                'npa'          => '01.02.888',
                'asal_pc_code' => $branchCode,
                'roles'        => ['bidang_administrasi'],
                'is_active'    => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $created->refresh();
        $this->assertSame('Pengurus Diubah', $created->name);
        $this->assertSame('01.02.888', $created->npa);
        $this->assertTrue($created->hasRole('bidang_administrasi'));
        $this->assertFalse($created->hasRole('sekretaris'));

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $created))
            ->assertRedirect(route('admin.users.index'));

        $this->assertFalse($created->fresh()->is_active);

        auth()->logout();
        $this->post('/login', [
            'email'    => 'pengurus.baru@example.com',
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_deactivate_self_or_last_active_superadmin(): void
    {
        $admin = $this->createUserWithRole('superadmin');

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $admin))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name'      => $admin->name,
                'email'     => $admin->email,
                'roles'     => ['anggota'],
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('roles');

        $this->assertTrue($admin->fresh()->hasRole('superadmin'));
    }

    public function test_period_activation_can_switch_ketua_and_deactivate_previous_ketua(): void
    {
        $admin = $this->createUserWithRole('superadmin');
        $oldKetua = $this->createUserWithRole('ketua', [
            'email'    => 'ketua.lama@example.com',
            'password' => 'Password123!',
        ]);
        $newKetua = $this->createUserWithRole('anggota', [
            'email'     => 'ketua.baru@example.com',
            'password'  => 'Password123!',
            'is_active' => false,
        ]);

        $newPeriod = OrganizationalPeriod::create([
            'name'       => 'Periode 2027-2029',
            'start_date' => '2027-01-01',
            'end_date'   => '2029-12-31',
            'is_active'  => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.periods.activate', $newPeriod), [
                'new_ketua_id'              => $newKetua->id,
                'deactivate_previous_ketua' => '1',
            ])
            ->assertRedirect(route('admin.periods.index'))
            ->assertSessionHas('success');

        $this->assertTrue($newPeriod->fresh()->is_active);
        $this->assertFalse($oldKetua->fresh()->is_active);
        $this->assertFalse($oldKetua->fresh()->hasRole('ketua'));
        $this->assertTrue($newKetua->fresh()->is_active);
        $this->assertTrue($newKetua->fresh()->hasRole('ketua'));

        auth()->logout();
        $this->post('/login', [
            'email'    => 'ketua.lama@example.com',
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', [
            'email'    => 'ketua.baru@example.com',
            'password' => 'Password123!',
        ])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($newKetua);
    }

    public function test_admin_can_delegate_access_and_optionally_deactivate_self(): void
    {
        $currentAdmin = $this->createUserWithRole('superadmin', [
            'email'    => 'admin.lama@example.com',
            'password' => 'Password123!',
        ]);
        $nextAdmin = $this->createUserWithRole('anggota', [
            'email'    => 'admin.baru@example.com',
            'password' => 'Password123!',
        ]);

        $this->actingAs($currentAdmin)
            ->post(route('admin.users.delegate-admin'), [
                'target_user_id'           => $nextAdmin->id,
                'deactivate_current_admin' => '1',
            ])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertTrue($nextAdmin->fresh()->is_active);
        $this->assertTrue($nextAdmin->fresh()->hasRole('superadmin'));
        $this->assertFalse($currentAdmin->fresh()->is_active);
        $this->assertFalse($currentAdmin->fresh()->hasRole('superadmin'));
    }

    public function test_admin_can_update_org_profile_and_manage_png_stamp(): void
    {
        Storage::fake('local');

        $admin = $this->createUserWithRole('superadmin');

        $fakeDisguisedPng = UploadedFile::fake()->createWithContent('cap-palsu.png', 'bukan gambar png');
        $this->actingAs($admin)
            ->put(route('admin.org-profile.update'), [
                'org_name' => 'PD Pemuda Persis Kabupaten Bandung',
                'stamp'    => $fakeDisguisedPng,
            ])
            ->assertSessionHasErrors('stamp');

        $validStamp = UploadedFile::fake()->image('cap-resmi.png', 200, 200);
        $this->actingAs($admin)
            ->put(route('admin.org-profile.update'), [
                'org_name' => 'PD Pemuda Persis Kabupaten Bandung',
                'address'  => 'Jl. Raya Banjaran, Pameungpeuk, Kab. Bandung',
                'phone'    => '022-5940123',
                'email'    => 'sekretariat@pemudapersis-kabbandung.or.id',
                'stamp'    => $validStamp,
            ])
            ->assertRedirect(route('admin.org-profile.edit'))
            ->assertSessionHas('success');

        $profile = OrganizationProfile::current();
        $this->assertNotNull($profile);
        $this->assertNotNull($profile->stamp_path);
        Storage::disk('local')->assertExists($profile->stamp_path);

        $this->actingAs($admin)
            ->get(route('admin.org-profile.stamp.preview'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tersedia');

        $this->actingAs($admin)
            ->delete(route('admin.org-profile.stamp.destroy'))
            ->assertRedirect(route('admin.org-profile.edit'))
            ->assertSessionHas('success');

        $this->assertNull($profile->fresh()->stamp_path);
    }

    public function test_all_admin_pages_and_anggota_branch_dashboard_render_cleanly(): void
    {
        $admin = $this->createUserWithRole('superadmin');
        $branch = ProvincialBranch::query()->firstOrFail();
        $anggota = $this->createUserWithRole('anggota', [
            'asal_pc_code' => $branch->code,
            'npa'          => 'ANG-901',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.users.index'))
            ->assertSee(route('admin.periods.index'))
            ->assertSee(route('admin.org-profile.edit'));

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Pelimpahan Akses Super Admin');

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Buat Akun Pengguna Baru');

        $this->actingAs($admin)
            ->get(route('admin.users.edit', $anggota))
            ->assertOk()
            ->assertSee($anggota->name);

        $this->actingAs($admin)
            ->get(route('admin.periods.index'))
            ->assertOk()
            ->assertSee('Daftar Periode Kepengurusan');

        $this->actingAs($admin)
            ->get(route('admin.periods.create'))
            ->assertOk()
            ->assertSee('Periode Kepengurusan Baru');

        $this->actingAs($admin)
            ->get(route('admin.org-profile.edit'))
            ->assertOk()
            ->assertSee('Profil &amp; Cap Resmi Organisasi', false);

        $this->actingAs($anggota)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($branch->name);
    }
}
