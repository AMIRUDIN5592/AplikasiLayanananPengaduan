<?php

namespace App\Modules\Complaints\Infrastructure;

use App\Models\User;
use App\Modules\Complaints\Application\ComplaintStore;
use App\Modules\Complaints\Domain\ComplaintEventType;
use App\Modules\Complaints\Domain\ComplaintState;
use App\Modules\Complaints\Domain\ComplaintStatus;
use App\Modules\Complaints\Domain\ComplaintUnavailable;
use App\Modules\Complaints\Domain\Coordinates;
use App\Modules\Districts\Infrastructure\District;
use App\Modules\Identity\Domain\Role;
use Closure;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class MysqlComplaintStore implements ComplaintStore
{
    public function transaction(Closure $operation): mixed
    {
        return DB::transaction($operation, attempts: 3);
    }

    public function activeAccount(int $id, Role $role, bool $exclusive = false, ?int $districtId = null): bool
    {
        $roles = $role === Role::Admin
            ? [Role::Admin->value, Role::SuperAdmin->value]
            : [$role->value];

        $query = User::query()
            ->whereKey($id)
            ->whereIn('role', $roles)
            ->where('is_active', true)
            ->when($districtId !== null, fn ($q) => $q->where('district_id', $districtId));

        return ($exclusive ? $query->lockForUpdate() : $query->sharedLock())->first(['id']) !== null;
    }

    public function activeDistrict(int $id): bool
    {
        return District::query()->whereKey($id)->active()->sharedLock()->first(['id']) !== null;
    }

    public function findSubmission(int $customerId, string $token): ?string
    {
        return Complaint::query()->where('customer_id', $customerId)->where('submission_token', $token)->value('reference');
    }

    public function createComplaint(int $customerId, int $districtId, string $type, string $location, string $description, string $token, DateTimeImmutable $at, ?Coordinates $coordinates = null): array
    {
        $reference = (string) Str::ulid();
        $id = Complaint::query()->insertGetId([
            'customer_id' => $customerId,
            'district_id' => $districtId,
            'reference' => $reference,
            'disturbance_type' => $type,
            'location' => $location,
            'latitude' => $coordinates?->latitude,
            'longitude' => $coordinates?->longitude,
            'description' => $description,
            'status' => ComplaintStatus::Waiting->value,
            'submission_token' => $token,
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        return ['id' => $id, 'reference' => $reference];
    }

    public function lockComplaint(int $id): ComplaintState
    {
        $complaint = Complaint::query()->lockForUpdate()->find($id) ?? throw new ComplaintUnavailable;
        $complaint->load([
            'assignment' => fn ($query) => $query->sharedLock(),
            'assignment.report' => fn ($query) => $query->sharedLock(),
        ]);

        return $complaint->workflowState();
    }

    public function verify(int $id, int $actorId, DateTimeImmutable $at): void
    {
        Complaint::query()->whereKey($id)->update(['verified_by' => $actorId, 'verified_at' => $at, 'updated_at' => $at]);
    }

    public function assign(int $id, int $officerId, int $actorId, DateTimeImmutable $at): void
    {
        ComplaintAssignment::query()->insert([
            'complaint_id' => $id,
            'officer_id' => $officerId,
            'assigned_by' => $actorId,
            'assigned_at' => $at,
        ]);
    }

    public function setStatus(int $id, ComplaintStatus $status, DateTimeImmutable $at): void
    {
        Complaint::query()->whereKey($id)->update([
            'status' => $status->value,
            'completed_at' => $status === ComplaintStatus::Completed ? $at : null,
            'updated_at' => $at,
        ]);
    }

    public function createReport(int $assignmentId, string $action, string $result, DateTimeImmutable $at): void
    {
        HandlingReport::query()->insert([
            'assignment_id' => $assignmentId,
            'action_taken' => $action,
            'result' => $result,
            'version' => 1,
            'submitted_at' => $at,
            'updated_at' => $at,
        ]);
    }

    public function updateReport(int $id, int $version, string $action, string $result, DateTimeImmutable $at): void
    {
        HandlingReport::query()->whereKey($id)->update([
            'action_taken' => $action,
            'result' => $result,
            'version' => $version,
            'updated_at' => $at,
        ]);
    }

    public function reviewReport(int $id, int $actorId, DateTimeImmutable $at): void
    {
        HandlingReport::query()->whereKey($id)->update(['reviewed_by' => $actorId, 'reviewed_at' => $at]);
    }

    public function appendEvent(int $complaintId, int $actorId, ComplaintEventType $type, DateTimeImmutable $at, ?ComplaintStatus $from = null, ?ComplaintStatus $to = null, ?int $reportVersion = null): void
    {
        ComplaintEvent::query()->insert([
            'complaint_id' => $complaintId,
            'actor_id' => $actorId,
            'event_type' => $type->value,
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'report_version' => $reportVersion,
            'occurred_at' => $at->format('Y-m-d H:i:s.u'),
        ]);
    }
}
