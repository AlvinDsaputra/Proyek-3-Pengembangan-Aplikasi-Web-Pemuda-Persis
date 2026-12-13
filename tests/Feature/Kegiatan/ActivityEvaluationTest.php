<?php

namespace Tests\Feature\Kegiatan;

class ActivityEvaluationTest extends KegiatanTestCase
{
    public function test_secretary_can_save_activity_evaluation_without_participant_evaluation(): void
    {
        $activity = $this->activity();
        $secretary = $this->member('sekretaris');
        $this->actingAs($secretary)->get(route('kegiatan.evaluations.index'))->assertOk();
        $this->get(route('kegiatan.evaluations.edit', $activity))->assertOk()->assertDontSee('participant_evaluation');
        $this->put(route('kegiatan.evaluations.update', $activity), [
            'highlights' => 'Materi tersampaikan', 'organization_evaluation' => 'Acara tepat waktu',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_evaluations', [
            'activity_id' => $activity->id, 'highlights' => 'Materi tersampaikan',
            'organization_evaluation' => 'Acara tepat waktu', 'evaluated_by' => $secretary->id,
        ]);
    }

    public function test_other_roles_cannot_edit_evaluation(): void
    {
        $activity = $this->activity();
        foreach (['anggota', 'ketua', 'bidang_administrasi', 'superadmin'] as $role) {
            $this->actingAs($this->member($role))->get(route('kegiatan.evaluations.index'))->assertForbidden();
            $this->put(route('kegiatan.evaluations.update', $activity), ['highlights' => 'Test', 'organization_evaluation' => 'Test'])->assertForbidden();
        }
    }
}

