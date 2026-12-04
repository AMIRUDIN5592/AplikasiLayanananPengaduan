<?php

namespace Tests\Feature;

use App\Modules\Complaints\Application\ComplaintWorkflow;
use App\Modules\Complaints\Domain\ComplaintStatus;
use App\Modules\Complaints\Infrastructure\Complaint;
use App\Modules\Complaints\Presentation\HandlingResultForm;
use App\Modules\Identity\Domain\Role;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\MysqlTestCase;

final class OfficerPostDelegationWorkflowTest extends MysqlTestCase
{
    public function test_assigned_officer_can_start_handle_and_complete_after_admin_delegation(): void
    {
        $customer = $this->user(Role::Customer);
        $admin = $this->user(Role::Admin);
        $district = $this->district();
        $otherDistrict = $this->district();
        $officer = $this->user(Role::FieldOfficer, $district->id);
        $officer->update(['name' => 'Petugas Kecamatan Cocok']);
        $otherDistrictOfficer = $this->user(Role::FieldOfficer, $otherDistrict->id);
        $otherDistrictOfficer->update(['name' => 'Petugas Kecamatan Lain']);
        $otherOfficer = $this->user(Role::FieldOfficer, $district->id);

        $workflow = app(ComplaintWorkflow::class);
        $reference = $workflow->submitComplaint(
            $customer->id,
            $district->id,
            'Pipa utama bocor',
            'Jl. Pahlawan No. 12',
            'Air menyembur di pinggir jalan.',
            (string) Str::uuid(),
        );
        $complaint = Complaint::query()->where('reference', $reference)->sole();

        $workflow->verifyComplaint($complaint->id, $admin->id);

        $this->actingAs($admin)
            ->get(route('admin.complaints.show', $reference))
            ->assertOk()
            ->assertSee('Petugas Kecamatan Cocok')
            ->assertDontSee('Petugas Kecamatan Lain');

        $this->actingAs($admin)
            ->post(route('admin.complaints.action', [$reference, 'tugaskan']), ['officer_id' => $otherDistrictOfficer->id])
            ->assertSessionHasErrors('officer_id');

        $workflow->assignOfficer($complaint->id, $admin->id, $officer->id);

        $this->actingAs($otherOfficer)
            ->post(route('officer.tasks.action', [$reference, 'mulai']))
            ->assertNotFound();

        $this->actingAs($customer)
            ->post(route('officer.tasks.action', [$reference, 'mulai']))
            ->assertForbidden();

        $this->actingAs($officer)
            ->get(route('officer.tasks.show', $reference))
            ->assertOk()
            ->assertSee('Mulai Penanganan')
            ->assertDontSee('Simpan Hasil');

        $this->actingAs($officer)
            ->post(route('officer.tasks.action', [$reference, 'mulai']))
            ->assertRedirect(route('officer.tasks.show', $reference));

        self::assertSame(ComplaintStatus::InProgress, $complaint->refresh()->status);

        $this->actingAs($officer)
            ->post(route('officer.tasks.action', [$reference, 'selesaikan']))
            ->assertSessionHasErrors('workflow');

        $this->actingAs($officer);
        Livewire::test(HandlingResultForm::class, ['reference' => $reference])
            ->set('actionTaken', 'Penggantian clamp pipa distribusi.')
            ->set('result', 'Kebocoran berhenti dan tekanan air kembali normal.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('officer.tasks.show', $reference));

        $this->actingAs($officer)
            ->get(route('officer.tasks.show', $reference))
            ->assertOk()
            ->assertSee('Konfirmasi Selesai');

        $this->actingAs($officer)
            ->post(route('officer.tasks.action', [$reference, 'selesaikan']))
            ->assertRedirect(route('officer.tasks.show', $reference));

        self::assertSame(ComplaintStatus::Completed, $complaint->refresh()->status);
        self::assertNotNull($complaint->completed_at);

        $this->actingAs($officer)
            ->getJson(route('officer.tasks.data', ['tab' => 'aktif']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 0);

        $this->actingAs($officer)
            ->getJson(route('officer.tasks.data', ['tab' => 'riwayat']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.reference', $reference);
    }
}
