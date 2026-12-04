<?php

namespace Tests\Feature;

use App\Modules\Complaints\Application\ComplaintWorkflow;
use App\Modules\Complaints\Infrastructure\Complaint;
use App\Modules\Identity\Domain\Role;
use Illuminate\Support\Str;
use Tests\MysqlTestCase;

final class ComplaintsDataTableTest extends MysqlTestCase
{
    public function test_admin_customer_and_officer_server_side_datatables_work_and_enforce_scope(): void
    {
        $customer = $this->user(Role::Customer);
        $otherCustomer = $this->user(Role::Customer);
        $admin = $this->user(Role::Admin);
        $district = $this->district();
        $officer = $this->user(Role::FieldOfficer, $district->id);

        $workflow = app(ComplaintWorkflow::class);
        $reference = $workflow->submitComplaint($customer->id, $district->id, 'Air mati total', 'Jl. Sudirman 5', 'Sejak malam.', (string) Str::uuid());
        $complaint = Complaint::query()->where('reference', $reference)->sole();

        $this->actingAs($customer)
            ->getJson(route('customer.complaints.data', ['draw' => 1, 'search' => 'Air mati', 'status' => 'waiting']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.reference', $reference);

        $this->actingAs($otherCustomer)
            ->getJson(route('customer.complaints.data', ['search' => 'Air mati']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 0);

        $this->actingAs($admin)
            ->getJson(route('admin.complaints.data', ['draw' => 2, 'district' => $district->id, 'search' => 'Sudirman']))
            ->assertOk()
            ->assertJsonPath('draw', 2)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.action_label', 'Verifikasi')
            ->assertJsonPath('data.0.progress_url', route('admin.complaints.progress', $reference));

        $workflow->verifyComplaint($complaint->id, $admin->id);
        $workflow->assignOfficer($complaint->id, $admin->id, $officer->id);
        $workflow->startProcessing($complaint->id, $admin->id);

        $this->actingAs($admin)
            ->getJson(route('admin.complaints.progress', $reference))
            ->assertOk()
            ->assertJsonPath('reference', $reference)
            ->assertJsonPath('progress_percent', 62)
            ->assertJsonCount(5, 'milestones')
            ->assertJsonCount(4, 'events');

        $this->actingAs($customer)
            ->getJson(route('admin.complaints.progress', $reference))
            ->assertForbidden();

        $this->actingAs($officer)
            ->getJson(route('officer.tasks.data', ['tab' => 'aktif', 'search' => 'Sudirman']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.reference', $reference);

        $this->actingAs($officer)
            ->getJson(route('officer.tasks.data', ['tab' => 'riwayat', 'search' => 'Sudirman']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 0);
    }
}
