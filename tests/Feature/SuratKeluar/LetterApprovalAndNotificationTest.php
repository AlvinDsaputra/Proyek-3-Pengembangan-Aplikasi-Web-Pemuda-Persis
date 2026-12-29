<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\OrganizationalPeriodSeeder;
use Database\Seeders\ProvincialBranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\Role;
use Modules\SuratKeluar\Models\LetterApprovalLog;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Tests\TestCase;

class LetterApprovalAndNotificationTest extends TestCase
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

    private function createDraftLetter(User $sekretaris, array $overrides = []): OutgoingLetter
    {
        $period = OrganizationalPeriod::active();
        $type = LetterType::firstOrCreate(
            ['code' => 'C.6'],
            ['name' => 'Undangan', 'is_active' => true]
        );
        $dest = LetterDestinationCode::firstOrCreate(
            ['code' => 'JJ'],
            ['name' => 'Jajaran Jamiyyah', 'is_active' => true]
        );

        return OutgoingLetter::create(array_merge([
            'organizational_period_id'   => $period->id,
            'letter_type_id'             => $type->id,
            'letter_destination_code_id' => $dest->id,
            'created_by'                 => $sekretaris->id,
            'sequence_number'            => 12,
            'letter_number'              => '012/I.2/JJ-C.6/XII/2026',
            'letter_date'                => '2026-12-14',
            'subject'                    => 'Undangan Rapat Pleno PD',
            'recipient_name'             => 'Seluruh PC Pemuda Persis Kab. Bandung',
            'recipient_address'          => 'Kabupaten Bandung',
            'body'                       => 'Dengan hormat, kami mengundang kehadiran seluruh pimpinan cabang.',
            'status'                     => 'draft',
        ], $overrides));
    }

    public function test_submitting_draft_logs_submission_and_notifies_ketua(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $letter = $this->createDraftLetter($sekretaris);

        $this->actingAs($sekretaris)
            ->patch(route('surat-keluar.draf.submit', $letter))
            ->assertRedirect(route('surat-keluar.draf.show', $letter));

        $letter->refresh();
        $this->assertSame('pending_approval', $letter->status);
        $this->assertNotNull($letter->submitted_at);

        $this->assertDatabaseHas('letter_approval_logs', [
            'outgoing_letter_id' => $letter->id,
            'user_id'            => $sekretaris->id,
            'action'             => 'submitted',
            'from_status'        => 'draft',
            'to_status'          => 'pending_approval',
        ]);

        $ketuaNotif = DB::table('notifications')
            ->where('notifiable_id', $ketua->id)
            ->whereNull('read_at')
            ->first();

        $this->assertNotNull($ketuaNotif);
        $payload = json_decode((string) $ketuaNotif->data, true);
        $this->assertSame('Draf Surat Menunggu Persetujuan', $payload['title']);
        $this->assertStringContainsString('012/I.2/JJ-C.6/XII/2026', $payload['message']);

        $this->actingAs($ketua)
            ->get(route('surat-keluar.persetujuan.index'))
            ->assertOk()
            ->assertSee('Undangan Rapat Pleno PD')
            ->assertSee('012/I.2/JJ-C.6/XII/2026');
    }

    public function test_ketua_can_approve_pending_letter_preserving_number_and_notifying_sekretaris(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $letter = $this->createDraftLetter($sekretaris, [
            'status'       => 'pending_approval',
            'submitted_at' => now(),
        ]);

        $originalNumber = $letter->letter_number;
        $originalSequence = $letter->sequence_number;

        $this->actingAs($ketua)
            ->get(route('surat-keluar.persetujuan.show', $letter))
            ->assertOk()
            ->assertSee('Pratinjau Surat');

        $this->actingAs($ketua)
            ->patch(route('surat-keluar.persetujuan.approve', $letter), [
                'approval_note' => 'Disetujui sesuai keputusan rapat.',
            ])
            ->assertRedirect(route('surat-keluar.persetujuan.show', $letter))
            ->assertSessionHas('success');

        $this->actingAs($ketua)
            ->get(route('surat-keluar.persetujuan.show', $letter))
            ->assertOk()
            ->assertSee('Unduh PDF Resmi')
            ->assertSee(route('surat-keluar.draf.pdf', $letter));

        $pdfResponse = $this->actingAs($ketua)
            ->get(route('surat-keluar.draf.pdf', $letter));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');

        $letter->refresh();
        $this->assertSame('approved', $letter->status);
        $this->assertSame($ketua->id, $letter->approved_by);
        $this->assertNotNull($letter->approved_at);
        $this->assertSame($originalNumber, $letter->letter_number);
        $this->assertSame($originalSequence, $letter->sequence_number);

        $this->assertDatabaseHas('letter_approval_logs', [
            'outgoing_letter_id' => $letter->id,
            'user_id'            => $ketua->id,
            'action'             => 'approved',
            'from_status'        => 'pending_approval',
            'to_status'          => 'approved',
            'notes'              => 'Disetujui sesuai keputusan rapat.',
        ]);

        $sekretarisNotif = DB::table('notifications')
            ->where('notifiable_id', $sekretaris->id)
            ->whereNull('read_at')
            ->first();

        $this->assertNotNull($sekretarisNotif);
        $payload = json_decode((string) $sekretarisNotif->data, true);
        $this->assertSame('Surat Keluar Disetujui', $payload['title']);
        $this->assertStringContainsString($originalNumber, $payload['message']);
    }

    public function test_ketua_revision_requires_note_preserves_number_and_resubmit_logs_resubmitted(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $letter = $this->createDraftLetter($sekretaris, [
            'status'       => 'pending_approval',
            'submitted_at' => now(),
        ]);

        $originalNumber = $letter->letter_number;
        $originalSequence = $letter->sequence_number;

        $this->actingAs($ketua)
            ->patch(route('surat-keluar.persetujuan.revision', $letter), [
                'revision_note' => '',
            ])
            ->assertSessionHasErrors('revision_note');

        $this->actingAs($ketua)
            ->patch(route('surat-keluar.persetujuan.revision', $letter), [
                'revision_note' => 'Mohon perbaiki tanggal pelaksanaan dan daftar undangan.',
            ])
            ->assertRedirect(route('surat-keluar.persetujuan.show', $letter))
            ->assertSessionHas('success');

        $letter->refresh();
        $this->assertSame('revision_needed', $letter->status);
        $this->assertSame('Mohon perbaiki tanggal pelaksanaan dan daftar undangan.', $letter->revision_note);
        $this->assertSame($originalNumber, $letter->letter_number);
        $this->assertSame($originalSequence, $letter->sequence_number);

        $this->assertDatabaseHas('letter_approval_logs', [
            'outgoing_letter_id' => $letter->id,
            'user_id'            => $ketua->id,
            'action'             => 'revision_requested',
            'from_status'        => 'pending_approval',
            'to_status'          => 'revision_needed',
        ]);

        $sekretarisNotif = DB::table('notifications')
            ->where('notifiable_id', $sekretaris->id)
            ->whereNull('read_at')
            ->first();
        $this->assertNotNull($sekretarisNotif);
        $payload = json_decode((string) $sekretarisNotif->data, true);
        $this->assertSame('Surat Keluar Perlu Revisi', $payload['title']);

        $this->actingAs($sekretaris)
            ->patch(route('surat-keluar.draf.submit', $letter))
            ->assertRedirect(route('surat-keluar.draf.show', $letter));

        $letter->refresh();
        $this->assertSame('pending_approval', $letter->status);
        $this->assertSame($originalNumber, $letter->letter_number);
        $this->assertSame($originalSequence, $letter->sequence_number);

        $this->assertDatabaseHas('letter_approval_logs', [
            'outgoing_letter_id' => $letter->id,
            'user_id'            => $sekretaris->id,
            'action'             => 'resubmitted',
            'from_status'        => 'revision_needed',
            'to_status'          => 'pending_approval',
        ]);

        $ketuaNotif = DB::table('notifications')
            ->where('notifiable_id', $ketua->id)
            ->whereNull('read_at')
            ->first();
        $this->assertNotNull($ketuaNotif);
        $ketuaPayload = json_decode((string) $ketuaNotif->data, true);
        $this->assertSame('Perbaikan Surat Diajukan Ulang', $ketuaPayload['title']);
    }

    public function test_non_ketua_roles_receive_403_on_approval_endpoints(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $bidangAdmin = $this->createUserWithRole('bidang_administrasi');
        $superadmin = $this->createUserWithRole('superadmin');
        $anggota = $this->createUserWithRole('anggota');

        $letter = $this->createDraftLetter($sekretaris, [
            'status'       => 'pending_approval',
            'submitted_at' => now(),
        ]);

        foreach ([$bidangAdmin, $superadmin, $anggota] as $actor) {
            $this->actingAs($actor)
                ->get(route('surat-keluar.persetujuan.index'))
                ->assertForbidden();

            $this->actingAs($actor)
                ->get(route('surat-keluar.persetujuan.show', $letter))
                ->assertForbidden();

            $this->actingAs($actor)
                ->patch(route('surat-keluar.persetujuan.approve', $letter))
                ->assertForbidden();

            $this->actingAs($actor)
                ->patch(route('surat-keluar.persetujuan.revision', $letter), [
                    'revision_note' => 'Catatan tidak sah dari role tanpa izin persetujuan.',
                ])
                ->assertForbidden();
        }
    }

    public function test_sekretaris_can_open_approval_queue_approve_and_request_revision(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $letterToApprove = $this->createDraftLetter($sekretaris, [
            'sequence_number' => 21,
            'letter_number'   => '021/I.2/JJ-C.6/XII/2026',
            'status'          => 'pending_approval',
            'submitted_at'    => now(),
        ]);
        $letterToRevise = $this->createDraftLetter($sekretaris, [
            'sequence_number' => 22,
            'letter_number'   => '022/I.2/JJ-C.6/XII/2026',
            'subject'         => 'Undangan Rapat Bidang',
            'status'          => 'pending_approval',
            'submitted_at'    => now(),
        ]);

        $this->actingAs($sekretaris)
            ->get(route('surat-keluar.persetujuan.index'))
            ->assertOk()
            ->assertSee('021/I.2/JJ-C.6/XII/2026')
            ->assertSee('022/I.2/JJ-C.6/XII/2026');

        $this->actingAs($sekretaris)
            ->get(route('surat-keluar.persetujuan.show', $letterToApprove))
            ->assertOk()
            ->assertSee('Pratinjau Surat');

        $this->actingAs($sekretaris)
            ->patch(route('surat-keluar.persetujuan.approve', $letterToApprove), [
                'approval_note' => 'Disetujui oleh Sekretaris atas mandat pimpinan.',
            ])
            ->assertRedirect(route('surat-keluar.persetujuan.show', $letterToApprove))
            ->assertSessionHas('success');

        $letterToApprove->refresh();
        $this->assertSame('approved', $letterToApprove->status);
        $this->assertSame($sekretaris->id, $letterToApprove->approved_by);
        $this->assertNotNull($letterToApprove->approved_at);

        $this->assertDatabaseHas('letter_approval_logs', [
            'outgoing_letter_id' => $letterToApprove->id,
            'user_id'            => $sekretaris->id,
            'action'             => 'approved',
            'from_status'        => 'pending_approval',
            'to_status'          => 'approved',
            'notes'              => 'Disetujui oleh Sekretaris atas mandat pimpinan.',
        ]);

        $this->actingAs($sekretaris)
            ->patch(route('surat-keluar.persetujuan.revision', $letterToRevise), [
                'revision_note' => 'Mohon sesuaikan susunan acara pada lampiran surat.',
            ])
            ->assertRedirect(route('surat-keluar.persetujuan.show', $letterToRevise))
            ->assertSessionHas('success');

        $letterToRevise->refresh();
        $this->assertSame('revision_needed', $letterToRevise->status);
        $this->assertSame('Mohon sesuaikan susunan acara pada lampiran surat.', $letterToRevise->revision_note);

        $this->assertDatabaseHas('letter_approval_logs', [
            'outgoing_letter_id' => $letterToRevise->id,
            'user_id'            => $sekretaris->id,
            'action'             => 'revision_requested',
            'from_status'        => 'pending_approval',
            'to_status'          => 'revision_needed',
        ]);
    }

    public function test_ketua_cannot_approve_or_revise_draft_or_already_approved_letter(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');

        $draft = $this->createDraftLetter($sekretaris, [
            'status' => 'draft',
        ]);

        $this->actingAs($ketua)
            ->get(route('surat-keluar.persetujuan.show', $draft))
            ->assertNotFound();

        $this->actingAs($ketua)
            ->patch(route('surat-keluar.persetujuan.approve', $draft))
            ->assertForbidden();

        $approved = $this->createDraftLetter($sekretaris, [
            'sequence_number' => 13,
            'letter_number'   => '013/I.2/JJ-C.6/XII/2026',
            'status'          => 'approved',
            'approved_by'     => $ketua->id,
            'approved_at'     => now(),
        ]);

        $this->actingAs($ketua)
            ->patch(route('surat-keluar.persetujuan.approve', $approved))
            ->assertForbidden();

        $this->actingAs($ketua)
            ->patch(route('surat-keluar.persetujuan.revision', $approved), [
                'revision_note' => 'Tidak boleh merevisi surat yang sudah disetujui.',
            ])
            ->assertForbidden();
    }

    public function test_notification_center_mark_read_mark_all_read_and_ownership_protection(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $letter = $this->createDraftLetter($sekretaris);

        $this->actingAs($sekretaris)
            ->patch(route('surat-keluar.draf.submit', $letter));

        $notif = DB::table('notifications')
            ->where('notifiable_id', $ketua->id)
            ->first();
        $this->assertNotNull($notif);

        $this->actingAs($sekretaris)
            ->post(route('notifications.read', $notif->id))
            ->assertNotFound();

        $this->actingAs($ketua)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Draf Surat Menunggu Persetujuan');

        $this->actingAs($ketua)
            ->post(route('notifications.read', $notif->id))
            ->assertRedirect(route('surat-keluar.persetujuan.show', $letter));

        $updated = DB::table('notifications')->where('id', $notif->id)->first();
        $this->assertNotNull($updated->read_at);

        $this->actingAs($ketua)
            ->patch(route('surat-keluar.persetujuan.approve', $letter));

        $this->actingAs($sekretaris)
            ->patch(route('notifications.read-all'))
            ->assertRedirect();

        $unreadCount = DB::table('notifications')
            ->where('notifiable_id', $sekretaris->id)
            ->whereNull('read_at')
            ->count();
        $this->assertSame(0, $unreadCount);
    }

    public function test_dashboards_render_queue_and_notifications_for_ketua_and_sekretaris(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $letter = $this->createDraftLetter($sekretaris);

        $this->actingAs($sekretaris)
            ->patch(route('surat-keluar.draf.submit', $letter));

        $this->actingAs($ketua)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Antrean Persetujuan Surat')
            ->assertSee('Undangan Rapat Pleno PD')
            ->assertSee('Persetujuan Surat');

        $this->actingAs($ketua)
            ->patch(route('surat-keluar.persetujuan.approve', $letter));

        $this->actingAs($sekretaris)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Notifikasi Terbaru')
            ->assertSee('Surat Keluar Disetujui')
            ->assertSee(route('surat-keluar.persetujuan.index'))
            ->assertSee(route('surat-keluar.master.index'));
    }
}
