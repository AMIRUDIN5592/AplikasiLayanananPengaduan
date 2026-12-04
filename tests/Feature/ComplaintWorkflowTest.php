<?php

namespace Tests\Feature;

use App\Modules\Complaints\Application\ComplaintWorkflow;
use App\Modules\Complaints\Domain\ComplaintEventType;
use App\Modules\Complaints\Domain\ComplaintStatus;
use App\Modules\Complaints\Infrastructure\Complaint;
use App\Modules\Complaints\Presentation\CreateComplaintForm;
use App\Modules\Complaints\Presentation\HandlingResultForm;
use App\Modules\Identity\Domain\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use RuntimeException;
use Tests\MysqlTestCase;

final class ComplaintWorkflowTest extends MysqlTestCase
{
    public function test_full_workflow_through_the_role_entrypoints(): void
    {
        $customer = $this->user();
        $district = $this->district();
        $admin = $this->user(Role::Admin);
        $officer = $this->user(Role::FieldOfficer, $district->id);

        $this->actingAs($customer)->get(route('customer.complaints.create'))->assertOk();
        $form = Livewire::test(CreateComplaintForm::class)
            ->set('districtId', (string) $district->id)
            ->set('disturbanceType', 'Air tidak mengalir')
            ->set('location', 'Jalan Pengujian 10')
            ->set('description', 'Gangguan sejak pagi.')
            ->call('save');

        $complaint = Complaint::query()->where('customer_id', $customer->id)->sole();
        $reference = $complaint->reference;
        self::assertNull($complaint->coordinates());
        $form->assertHasNoErrors()->assertRedirect(route('customer.complaints.show', $reference));

        $this->get(route('customer.complaints.show', $reference))->assertOk()->assertSee('Menunggu');
        $this->actingAs($admin)->get(route('admin.complaints.index', [
            'status' => 'waiting', 'district' => $district->id,
        ]))->assertOk()->assertSee('Air tidak mengalir');

        $this->adminAction($reference, 'tugaskan', ['officer_id' => $officer->id])->assertSessionHasErrors('workflow');
        $this->adminAction($reference, 'verifikasi')->assertRedirect();
        $this->adminAction($reference, 'mulai')->assertSessionHasErrors('workflow');
        $this->adminAction($reference, 'tugaskan', ['officer_id' => $officer->id])->assertRedirect();

        $this->actingAs($officer)->get(route('officer.tasks.index'))->assertOk()->assertSee('Jalan Pengujian 10');
        $this->get(route('officer.tasks.show', $reference))->assertOk()->assertDontSee('Simpan Hasil');

        $this->actingAs($admin);
        $this->adminAction($reference, 'mulai')->assertRedirect();
        $this->adminAction($reference, 'selesaikan')->assertSessionHasErrors('workflow');

        $this->actingAs($officer)->get(route('officer.tasks.show', $reference))->assertOk()->assertSee('Simpan Hasil');
        Livewire::test(HandlingResultForm::class, ['reference' => $reference])
            ->set('actionTaken', 'Periksa katup.')
            ->set('result', 'Aliran membaik.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('officer.tasks.show', $reference));

        Livewire::test(HandlingResultForm::class, ['reference' => $reference])
            ->set('result', 'Aliran kembali normal.')
            ->call('save')
            ->assertHasNoErrors();

        $this->actingAs($admin)->get(route('admin.complaints.show', $reference))
            ->assertOk()->assertSee('Aliran kembali normal.');
        $this->adminAction($reference, 'periksa', ['version' => 1])->assertSessionHasErrors('workflow');
        $this->adminAction($reference, 'periksa', ['version' => 2])->assertRedirect();
        $this->adminAction($reference, 'selesaikan')->assertRedirect();
        $this->adminAction($reference, 'selesaikan')->assertSessionHasErrors('workflow');

        $this->actingAs($customer)->get(route('customer.complaints.show', $reference))->assertOk()
            ->assertSee('Selesai')->assertDontSee('Aliran kembali normal.')->assertDontSee('Pengaduan diverifikasi');
        $this->actingAs($officer)->get(route('officer.tasks.index'))->assertOk()->assertDontSee('Jalan Pengujian 10');
        $this->get(route('officer.tasks.index', ['tab' => 'riwayat']))->assertOk()->assertSee('Jalan Pengujian 10');

        self::assertSame(ComplaintStatus::Completed, $complaint->refresh()->status);
        self::assertSame(ComplaintEventType::cases(), $complaint->events->pluck('event_type')->all());
    }

    public function test_inputs_and_area_permissions_are_enforced_on_the_server(): void
    {
        $customer = $this->user();
        $otherCustomer = $this->user();
        $district = $this->district();
        $inactiveDistrict = $this->district(false);
        $admin = $this->user(Role::Admin);
        $officer = $this->user(Role::FieldOfficer, $district->id);
        $otherOfficer = $this->user(Role::FieldOfficer, $district->id);

        $this->actingAs($customer);
        Livewire::test(CreateComplaintForm::class)->call('save')
            ->assertHasErrors(['districtId', 'disturbanceType', 'location', 'description']);
        Livewire::test(CreateComplaintForm::class)
            ->set('districtId', (string) $inactiveDistrict->id)
            ->set('disturbanceType', 'Air keruh')->set('location', 'Jalan Uji')->set('description', 'Sampel.')
            ->call('save')->assertHasErrors('districtId');

        $workflow = app(ComplaintWorkflow::class);
        $reference = $workflow->submitComplaint($customer->id, $district->id, 'Air keruh', 'Jalan Uji', 'Sampel.', (string) Str::uuid());
        $complaint = Complaint::query()->where('reference', $reference)->sole();
        $workflow->verifyComplaint($complaint->id, $admin->id);
        $workflow->assignOfficer($complaint->id, $admin->id, $officer->id);
        $workflow->startProcessing($complaint->id, $admin->id);

        $this->actingAs($otherCustomer)->get(route('customer.complaints.show', $reference))->assertNotFound()->assertDontSee('Sampel.');
        $this->adminAction($reference, 'selesaikan')->assertForbidden();
        $this->actingAs($otherOfficer)->get(route('officer.tasks.index'))->assertOk()->assertDontSee('Jalan Uji');
        $this->get(route('officer.tasks.show', $reference))->assertNotFound();
        Livewire::test(HandlingResultForm::class, ['reference' => $reference])->assertNotFound();
        self::assertNull($complaint->assignment->report);
    }

    public function test_retry_uses_original_submission_even_after_district_deactivation(): void
    {
        $customer = $this->user();
        $district = $this->district();
        $workflow = app(ComplaintWorkflow::class);
        $token = (string) Str::uuid();

        $reference = $workflow->submitComplaint($customer->id, $district->id, 'Air keruh', 'Lokasi', 'Uji.', $token);
        $district->update(['is_active' => false]);
        $retry = $workflow->submitComplaint($customer->id, $district->id, 'Air keruh', 'Lokasi', 'Uji.', $token);

        self::assertSame($reference, $retry);
        $complaint = Complaint::query()->where('customer_id', $customer->id)->sole();
        self::assertCount(1, $complaint->events);
    }

    public function test_event_failure_rolls_back_status_and_event_together(): void
    {
        $customer = $this->user();
        $district = $this->district();
        $admin = $this->user(Role::Admin);
        $officer = $this->user(Role::FieldOfficer, $district->id);
        $workflow = app(ComplaintWorkflow::class);
        $reference = $workflow->submitComplaint($customer->id, $district->id, 'Air keruh', 'Lokasi', 'Uji.', (string) Str::uuid());
        $complaint = Complaint::query()->where('reference', $reference)->sole();
        $workflow->verifyComplaint($complaint->id, $admin->id);
        $workflow->assignOfficer($complaint->id, $admin->id, $officer->id);

        DB::beforeExecuting(static function (string $sql) {
            if (str_starts_with($sql, 'insert into '.chr(96).'complaint_events'.chr(96))) {
                throw new RuntimeException('Simulasi kegagalan event');
            }
        });

        try {
            $workflow->startProcessing($complaint->id, $admin->id);
            self::fail('Kegagalan event seharusnya membatalkan transaksi.');
        } catch (RuntimeException $failure) {
            self::assertSame('Simulasi kegagalan event', $failure->getMessage());
        }

        self::assertSame(ComplaintStatus::Waiting, $complaint->refresh()->status);
        self::assertCount(3, $complaint->events);
    }

    public function test_device_location_validates_coordinates_and_exposes_the_map_to_authorized_roles(): void
    {
        $customer = $this->user();
        $district = $this->district();
        $admin = $this->user(Role::Admin);
        $officer = $this->user(Role::FieldOfficer, $district->id);
        $otherOfficer = $this->user(Role::FieldOfficer, $district->id);
        $this->actingAs($customer);

        $form = Livewire::test(CreateComplaintForm::class)
            ->set('districtId', (string) $district->id)
            ->set('disturbanceType', 'Air tidak mengalir')
            ->set('description', 'Gangguan sejak pagi.')
            ->set('locationMode', 'device')
            ->call('save')
            ->assertHasErrors(['latitude', 'longitude'])
            ->assertHasNoErrors('location');

        $form->set('latitude', '-91')
            ->set('longitude', '106.816666')
            ->call('save')
            ->assertHasErrors('latitude');

        $form->set('latitude', '-6.200001')
            ->call('save')
            ->assertHasNoErrors();

        $complaint = Complaint::query()->where('customer_id', $customer->id)->sole();
        self::assertSame('Lokasi perangkat', $complaint->location);
        self::assertSame('-6.200001, 106.816666', $complaint->coordinates()->label());

        $this->get(route('customer.complaints.show', $complaint->reference))
            ->assertOk()->assertSee('Buka di Peta')->assertSee('query=-6.200001%2C%20106.816666');
        $this->actingAs($admin)->get(route('admin.complaints.show', $complaint->reference))
            ->assertOk()->assertSee('-6.200001, 106.816666');

        $workflow = app(ComplaintWorkflow::class);
        $workflow->verifyComplaint($complaint->id, $admin->id);
        $workflow->assignOfficer($complaint->id, $admin->id, $officer->id);

        $this->actingAs($officer)->get(route('officer.tasks.show', $complaint->reference))
            ->assertOk()->assertSee('Buka di Peta');
        $this->actingAs($otherOfficer)->get(route('officer.tasks.show', $complaint->reference))
            ->assertNotFound()->assertDontSee('-6.200001');
    }

    public function test_manual_address_is_required_and_ignores_device_coordinates(): void
    {
        $customer = $this->user();
        $district = $this->district();
        $this->actingAs($customer);

        Livewire::test(CreateComplaintForm::class)
            ->set('districtId', (string) $district->id)
            ->set('disturbanceType', 'Air keruh')
            ->set('description', 'Gangguan sejak pagi.')
            ->set('latitude', '-6.200001')
            ->set('longitude', '106.816666')
            ->call('save')
            ->assertHasErrors('location')
            ->set('location', '0')
            ->call('save')
            ->assertHasNoErrors();

        $complaint = Complaint::query()->where('customer_id', $customer->id)->sole();
        self::assertSame('0', $complaint->location);
        self::assertNull($complaint->coordinates());
    }

    private function adminAction(string $reference, string $action, array $payload = []): TestResponse
    {
        return $this->from(route('admin.complaints.show', $reference))->post(route('admin.complaints.action', [$reference, $action]), $payload);
    }
}
