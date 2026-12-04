<?php

namespace App\Modules\Complaints\Application;

use App\Modules\Complaints\Domain\ComplaintEventType;
use App\Modules\Complaints\Domain\ComplaintState;
use App\Modules\Complaints\Domain\ComplaintStatus;
use App\Modules\Complaints\Domain\Coordinates;
use App\Modules\Identity\Domain\Role;
use Closure;
use DateTimeImmutable;

interface ComplaintStore
{
    public function transaction(Closure $operation): mixed;

    public function activeAccount(int $id, Role $role, bool $exclusive = false, ?int $districtId = null): bool;

    public function activeDistrict(int $id): bool;

    public function findSubmission(int $customerId, string $token): ?string;

    /** @return array{id: int, reference: string} */
    public function createComplaint(int $customerId, int $districtId, string $type, string $location, string $description, string $token, DateTimeImmutable $at, ?Coordinates $coordinates = null): array;

    public function lockComplaint(int $id): ComplaintState;

    public function verify(int $id, int $actorId, DateTimeImmutable $at): void;

    public function assign(int $id, int $officerId, int $actorId, DateTimeImmutable $at): void;

    public function setStatus(int $id, ComplaintStatus $status, DateTimeImmutable $at): void;

    public function createReport(int $assignmentId, string $action, string $result, DateTimeImmutable $at): void;

    public function updateReport(int $id, int $version, string $action, string $result, DateTimeImmutable $at): void;

    public function reviewReport(int $id, int $actorId, DateTimeImmutable $at): void;

    public function appendEvent(int $complaintId, int $actorId, ComplaintEventType $type, DateTimeImmutable $at, ?ComplaintStatus $from = null, ?ComplaintStatus $to = null, ?int $reportVersion = null): void;
}
