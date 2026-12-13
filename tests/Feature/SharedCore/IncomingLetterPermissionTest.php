<?php

namespace Tests\Feature\SharedCore;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SharedCore\Models\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IncomingLetterPermissionTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PERMISSIONS = ['surat-masuk.view', 'surat-masuk.report', 'surat-masuk.delete'];

    public static function roleProvider(): array
    {
        return [
            'sekretaris'          => ['sekretaris', ['surat-masuk.view', 'surat-masuk.report', 'surat-masuk.delete']],
            'ketua'               => ['ketua', ['surat-masuk.view', 'surat-masuk.report']],
            'bidang administrasi' => ['bidang_administrasi', ['surat-masuk.view']],
            'superadmin'          => ['superadmin', []],
            'anggota'             => ['anggota', []],
        ];
    }

    #[DataProvider('roleProvider')]
    public function test_permission_surat_masuk_sesuai_role(string $roleSlug, array $allowed): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id, ['assigned_by' => $user->id, 'assigned_at' => now()]);

        foreach (self::NEW_PERMISSIONS as $permission) {
            $this->assertSame(
                in_array($permission, $allowed, true),
                $user->hasPermission($permission),
                "Hak akses {$permission} untuk role {$roleSlug} tidak sesuai."
            );
        }

        // Menu Surat Masuk hanya muncul untuk role yang boleh melihatnya
        $sidebar = $this->actingAs($user)->view('layouts.navigation');
        in_array('surat-masuk.view', $allowed, true)
            ? $sidebar->assertSee('Surat Masuk')
            : $sidebar->assertDontSee('Surat Masuk');
    }
}
