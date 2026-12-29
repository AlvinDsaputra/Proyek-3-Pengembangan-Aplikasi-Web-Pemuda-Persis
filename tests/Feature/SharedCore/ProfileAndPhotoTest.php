<?php

namespace Tests\Feature\SharedCore;

use App\Models\User;
use Database\Seeders\OrganizationalPeriodSeeder;
use Database\Seeders\ProvincialBranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\ProvincialBranch;
use Modules\SharedCore\Models\Role;
use Tests\TestCase;

class ProfileAndPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProvincialBranchSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(OrganizationalPeriodSeeder::class);

        Storage::fake('local');
        Storage::fake('public');
    }

    private function createUserWithRoles(array $roleSlugs, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'is_active' => true,
        ], $attributes));

        foreach ($roleSlugs as $slug) {
            $role = Role::where('slug', $slug)->firstOrFail();
            $user->roles()->attach($role->id, [
                'period_id'   => OrganizationalPeriod::active()?->id,
                'assigned_by' => $user->id,
                'assigned_at' => now(),
            ]);
        }

        return $user;
    }

    private function createValidJpeg(string $filename, int $width = 320, int $height = 320): UploadedFile
    {
        $app0 = "\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00";
        $sof0 = "\xFF\xC0\x00\x11\x08" . pack('nn', $height, $width) . "\x03\x01\x11\x00\x02\x11\x01\x03\x11\x01";
        $sos = "\xFF\xDA\x00\x0C\x03\x01\x00\x02\x11\x03\x11\x00\x3F\x00\x00";
        $bytes = "\xFF\xD8" . $app0 . $sof0 . $sos . "\xFF\xD9";

        return UploadedFile::fake()->createWithContent($filename, $bytes);
    }

    public function test_profile_page_renders_in_indonesian_with_npa_asal_pc_password_and_default_logo(): void
    {
        $branch = ProvincialBranch::query()->orderBy('name')->firstOrFail();
        $user = $this->createUserWithRoles(['anggota'], [
            'name'         => 'Ridwan Anggota',
            'npa'          => '01.02.1001',
            'asal_pc_code' => $branch->code,
        ]);

        $this->assertFalse($user->hasProfilePhoto());
        $this->assertSame(asset('images/avatar-pemuda-persis.png'), $user->avatarUrl());

        $response = $this->actingAs($user)->get(route('profile.edit'));

        $response
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee('Informasi Akun')
            ->assertSee('Nomor Pokok Anggota (NPA)')
            ->assertSee('Asal Pimpinan Cabang (PC)')
            ->assertSee('Perbarui Kata Sandi')
            ->assertSee('Simpan Perubahan')
            ->assertSee('Simpan Kata Sandi')
            ->assertSee('images/avatar-pemuda-persis.png')
            ->assertSee('images/logo-pemuda-persis.png')
            ->assertSee('01.02.1001')
            ->assertSee($branch->name)
            ->assertDontSee('Pimpinan Pusat')
            ->assertDontSee('Delete Account');
    }

    public function test_user_can_update_name_email_npa_and_asal_pc_dynamically_for_surat_keluar(): void
    {
        $branches = ProvincialBranch::query()->orderBy('name')->take(2)->get();
        $firstBranch = $branches[0];
        $secondBranch = $branches[1];

        $ketua = $this->createUserWithRoles(['ketua'], [
            'name'         => 'Ketua Lama',
            'email'        => 'ketua.awal@example.com',
            'npa'          => 'KTU-001',
            'asal_pc_code' => $firstBranch->code,
        ]);

        $response = $this->actingAs($ketua)
            ->patch(route('profile.update'), [
                'name'         => 'Ketua Diperbarui',
                'email'        => 'ketua.baru@example.com',
                'npa'          => 'KTU-999',
                'asal_pc_code' => $secondBranch->code,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-updated');

        $ketua->refresh();

        $this->assertSame('Ketua Diperbarui', $ketua->name);
        $this->assertSame('ketua.baru@example.com', $ketua->email);
        $this->assertSame('KTU-999', $ketua->npa);
        $this->assertSame($secondBranch->code, $ketua->asal_pc_code);
        $this->assertNull($ketua->email_verified_at);

        // SuratKeluar membaca NPA pejabat secara dinamis dari tabel users berdasarkan role.
        $suratOfficerNpa = User::whereHas('roles', fn ($q) => $q->where('slug', 'ketua'))->first()?->npa;
        $this->assertSame('KTU-999', $suratOfficerNpa);
    }

    public function test_duplicate_npa_and_invalid_asal_pc_code_are_rejected(): void
    {
        $branch = ProvincialBranch::query()->firstOrFail();

        $this->createUserWithRoles(['anggota'], [
            'npa'          => '01.02.7777',
            'asal_pc_code' => $branch->code,
        ]);

        $user = $this->createUserWithRoles(['anggota'], [
            'npa'          => '01.02.8888',
            'asal_pc_code' => $branch->code,
        ]);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name'         => $user->name,
                'email'        => $user->email,
                'npa'          => '01.02.7777',
                'asal_pc_code' => $branch->code,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('npa');

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name'         => $user->name,
                'email'        => $user->email,
                'npa'          => '01.02.8888',
                'asal_pc_code' => 'PC-INVALID-999',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('asal_pc_code');

        $user->refresh();
        $this->assertSame('01.02.8888', $user->npa);
        $this->assertSame($branch->code, $user->asal_pc_code);
    }

    public function test_pure_anggota_cannot_clear_npa_or_asal_pc_but_superadmin_can(): void
    {
        $branch = ProvincialBranch::query()->firstOrFail();

        $anggota = $this->createUserWithRoles(['anggota'], [
            'npa'          => 'ANG-2026-01',
            'asal_pc_code' => $branch->code,
        ]);

        $this->actingAs($anggota)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name'         => $anggota->name,
                'email'        => $anggota->email,
                'npa'          => '   ',
                'asal_pc_code' => '',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['npa', 'asal_pc_code']);

        $anggota->refresh();
        $this->assertSame('ANG-2026-01', $anggota->npa);
        $this->assertSame($branch->code, $anggota->asal_pc_code);

        // Mengirim foto saja tanpa field npa/asal_pc_code tetap lolos dan mempertahankan NPA & PC.
        $this->actingAs($anggota)
            ->patch(route('profile.update'), [
                'name'  => $anggota->name,
                'email' => $anggota->email,
                'photo' => UploadedFile::fake()->image('anggota.png', 200, 200),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $anggota->refresh();
        $this->assertSame('ANG-2026-01', $anggota->npa);
        $this->assertSame($branch->code, $anggota->asal_pc_code);

        $superadmin = $this->createUserWithRoles(['superadmin'], [
            'npa'          => 'ADM-001',
            'asal_pc_code' => $branch->code,
        ]);

        $this->actingAs($superadmin)
            ->patch(route('profile.update'), [
                'name'         => $superadmin->name,
                'email'        => $superadmin->email,
                'npa'          => '',
                'asal_pc_code' => '',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $superadmin->refresh();
        $this->assertNull($superadmin->npa);
        $this->assertNull($superadmin->asal_pc_code);
    }

    public function test_mass_assignment_protection_ignores_privileged_fields(): void
    {
        $branch = ProvincialBranch::query()->firstOrFail();
        $user = $this->createUserWithRoles(['anggota'], [
            'npa'          => 'ANG-SAFE-01',
            'asal_pc_code' => $branch->code,
            'is_active'    => true,
        ]);

        $originalVerifiedAt = $user->email_verified_at;

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name'               => 'Nama Valid',
                'email'              => $user->email,
                'npa'                => 'ANG-SAFE-01',
                'asal_pc_code'       => $branch->code,
                'is_active'          => false,
                'profile_photo_path' => 'hack.png',
                'password'           => 'hacked-password',
                'email_verified_at'  => null,
                'roles'              => ['superadmin'],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Nama Valid', $user->name);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->profile_photo_path);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertEquals($originalVerifiedAt, $user->email_verified_at);
        $this->assertFalse($user->hasRole('superadmin'));
    }

    public function test_upload_serve_replace_and_delete_profile_photo_privately(): void
    {
        $user = $this->createUserWithRoles(['sekretaris']);
        $otherUser = $this->createUserWithRoles(['ketua']);

        $this->get(route('profile.photo'))->assertRedirect(route('login'));
        $this->delete(route('profile.photo.destroy'))->assertRedirect(route('login'));

        $this->actingAs($user)->get(route('profile.photo'))->assertNotFound();

        $pngFile = UploadedFile::fake()->image('profil-awal.png', 240, 240);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name'  => $user->name,
                'email' => $user->email,
                'photo' => $pngFile,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-updated');

        $user->refresh();
        $firstPath = $user->profile_photo_path;

        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith("profile-photos/{$user->id}/", $firstPath);
        $this->assertTrue($user->hasProfilePhoto());
        $this->assertStringContainsString('/profile/photo', $user->avatarUrl());
        Storage::disk('local')->assertExists($firstPath);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $photoResponse = $this->actingAs($user)->get(route('profile.photo'));

        $photoResponse
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = strtolower((string) $photoResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);

        // Pengguna lain tidak dapat melihat foto milik pengguna pertama.
        $this->actingAs($otherUser)->get(route('profile.photo'))->assertNotFound();

        // Mengganti foto dengan JPG baru menghapus file PNG lama di disk local.
        $jpgFile = $this->createValidJpeg('profil-baru.jpg', 320, 320);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name'  => $user->name,
                'email' => $user->email,
                'photo' => $jpgFile,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $secondPath = $user->profile_photo_path;

        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);

        $this->actingAs($user)
            ->get(route('profile.photo'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Menghapus foto mengembalikan fallback ke logo bawaan Pemuda Persis.
        $this->actingAs($user)
            ->delete(route('profile.photo.destroy'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'photo-deleted');

        $user->refresh();

        $this->assertNull($user->profile_photo_path);
        $this->assertFalse($user->hasProfilePhoto());
        $this->assertSame(asset('images/avatar-pemuda-persis.png'), $user->avatarUrl());
        Storage::disk('local')->assertMissing($secondPath);
        $this->actingAs($user)->get(route('profile.photo'))->assertNotFound();
    }

    public function test_invalid_non_image_oversized_and_traversal_profile_photos_are_rejected(): void
    {
        $user = $this->createUserWithRoles(['sekretaris']);

        $fakeTextPng = UploadedFile::fake()->createWithContent('bukan-gambar.png', 'plain text payload');
        $fakePhpJpg = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1; ?>');
        $pdfFile = UploadedFile::fake()->create('berkas.pdf', 120, 'application/pdf');
        $tooSmall = UploadedFile::fake()->image('kecil.png', 50, 50);
        $oversized = UploadedFile::fake()->image('besar.png', 400, 400)->size(2049);

        foreach ([$fakeTextPng, $fakePhpJpg, $pdfFile, $tooSmall, $oversized] as $invalidFile) {
            $this->actingAs($user)
                ->from(route('profile.edit'))
                ->patch(route('profile.update'), [
                    'name'  => $user->name,
                    'email' => $user->email,
                    'photo' => $invalidFile,
                ])
                ->assertRedirect(route('profile.edit'))
                ->assertSessionHasErrors('photo');
        }

        $this->assertNull($user->fresh()->profile_photo_path);
        $this->assertSame([], Storage::disk('local')->allFiles());

        // Path traversal di kolom database tetap diblokir oleh controller & helper model.
        $user->forceFill(['profile_photo_path' => '../.env'])->save();
        $this->assertFalse($user->fresh()->hasProfilePhoto());
        $this->actingAs($user)->get(route('profile.photo'))->assertNotFound();
    }

    public function test_login_page_does_not_leak_demo_credentials_or_pimpinan_pusat(): void
    {
        $response = $this->get(route('login'));

        $response
            ->assertOk()
            ->assertSee('Masuk ke Akun')
            ->assertSee('PD Pemuda Persis')
            ->assertSee('Portal Administrasi, Arsip, dan Kegiatan Daerah')
            ->assertSee('images/logo-pemuda-persis.png')
            ->assertDontSee('Kembali ke Katalog Kegiatan', false)
            ->assertDontSee('admin@test.com', false)
            ->assertDontSee('ketua@test.com', false)
            ->assertDontSee('sekretaris@test.com', false)
            ->assertDontSee('Pimpinan Pusat', false)
            ->assertDontSee('—', false)
            ->assertDontSee('&mdash;', false)
            ->assertDontSee('pp-star-border', false);

        $html = (string) $response->getContent();
        $this->assertSame(1, preg_match_all('/<h1\b/i', $html));
        $this->assertMatchesRegularExpression('/<input\b[^>]*\btype="password"[^>]*:type="show \? \'text\' : \'password\'"/s', $html);

        $htmlWithoutScripts = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $html);
        $visibleText = strtolower(strip_tags((string) $htmlWithoutScripts));

        $this->assertStringNotContainsString('password', $visibleText);
    }

    public function test_all_auth_pages_and_topbar_avatar_states_follow_theme_and_accessibility_rules(): void
    {
        $guestUrls = [
            route('login'),
            route('password.request'),
            route('password.reset', ['token' => 'sample-reset-token']),
        ];

        foreach ($guestUrls as $url) {
            $res = $this->get($url)->assertOk();
            $html = (string) $res->getContent();

            $this->assertSame(1, preg_match_all('/<h1\b/i', $html), "Expected single h1 on {$url}");
            $res->assertSee('Navigasi publik', false)
                ->assertDontSee('Pimpinan Pusat', false)
                ->assertDontSee('—', false)
                ->assertDontSee('&mdash;', false);

            $visibleText = strtolower(strip_tags((string) preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $html)));
            $this->assertStringNotContainsString('password', $visibleText, "Unexpected English 'password' on {$url}");
        }

        $unverifiedUser = $this->createUserWithRoles(['anggota'], [
            'email_verified_at' => null,
        ]);

        foreach ([route('verification.notice'), route('password.confirm')] as $authUrl) {
            $res = $this->actingAs($unverifiedUser)->get($authUrl)->assertOk();
            $html = (string) $res->getContent();

            $this->assertSame(1, preg_match_all('/<h1\b/i', $html), "Expected single h1 on {$authUrl}");
            $res->assertDontSee('Pimpinan Pusat', false)
                ->assertDontSee('—', false)
                ->assertDontSee('&mdash;', false);

            $visibleText = strtolower(strip_tags((string) preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $html)));
            $this->assertStringNotContainsString('password', $visibleText, "Unexpected English 'password' on {$authUrl}");
        }

        // Topbar memakai medali bg-pine + logo bintang 40px saat belum unggah foto, dan halaman profil memakai medali h-32 w-32 avatar-pemuda-persis.png
        $profileDefault = $this->actingAs($unverifiedUser)->get(route('profile.edit'))->assertOk();
        $profileDefault
            ->assertSee('h-32 w-32', false)
            ->assertSee('images/avatar-pemuda-persis.png', false)
            ->assertSee('h-10 w-10', false)
            ->assertSee('bg-pine p-1 shadow-sm ring-1 ring-pine/20', false);
    }
}
