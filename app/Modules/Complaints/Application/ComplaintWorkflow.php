<?php

namespace App\Modules\Complaints\Application;

use App\Modules\Complaints\Domain\ComplaintEventType as Event;
use App\Modules\Complaints\Domain\ComplaintStage as Stage;
use App\Modules\Complaints\Domain\ComplaintState;
use App\Modules\Complaints\Domain\ComplaintStatus as Status;
use App\Modules\Complaints\Domain\ComplaintUnavailable;
use App\Modules\Complaints\Domain\Coordinates;
use App\Modules\Complaints\Domain\WorkflowConflict;
use App\Modules\Identity\Domain\Role;
use Closure;
use DateTimeImmutable;
use DateTimeZone;

final readonly class ComplaintWorkflow
{
    public function __construct(private ComplaintStore $store) {}

    public function submitComplaint(int $actorId, int $districtId, string $type, string $location, string $description, string $token, ?Coordinates $coordinates = null): string
    {
        return $this->store->transaction(function () use ($actorId, $districtId, $type, $location, $description, $token, $coordinates) {
            if (! $this->store->activeAccount($actorId, Role::Customer, exclusive: true)) {
                throw new ComplaintUnavailable;
            }

            $previous = $this->store->findSubmission($actorId, $token);

            if ($previous !== null) {
                return $previous;
            }

            if (! $this->store->activeDistrict($districtId)) {
                throw new WorkflowConflict('Pilih kecamatan yang masih tersedia.', 'districtId');
            }

            $at = $this->now();
            $complaint = $this->store->createComplaint($actorId, $districtId, $type, $location, $description, $token, $at, $coordinates);
            $this->store->appendEvent($complaint['id'], $actorId, Event::Submitted, $at, to: Status::Waiting);

            return $complaint['reference'];
        });
    }

    public function verifyComplaint(int $id, int $actorId): void
    {
        $this->mutate($id, $actorId, Role::Admin, function (ComplaintState $state, DateTimeImmutable $at) use ($actorId) {
            $state->requireStage(Stage::New);
            $this->store->verify($state->id, $actorId, $at);
            $this->store->appendEvent($state->id, $actorId, Event::Verified, $at);
        });
    }

    public function assignOfficer(int $id, int $actorId, int $officerId): void
    {
        $this->mutate($id, $actorId, Role::Admin, function (ComplaintState $state, DateTimeImmutable $at) use ($actorId, $officerId) {
            $state->requireStage(Stage::Verified);

            if (! $this->store->activeAccount($officerId, Role::FieldOfficer, districtId: $state->districtId)) {
                throw new WorkflowConflict('Pilih petugas lapangan aktif yang sesuai dengan kecamatan pengaduan.', 'officer_id');
            }

            $this->store->assign($state->id, $officerId, $actorId, $at);
            $this->store->appendEvent($state->id, $actorId, Event::Assigned, $at);
        });
    }

    public function startProcessing(int $id, int $actorId): void
    {
        $this->mutate($id, $actorId, Role::Admin, function (ComplaintState $state, DateTimeImmutable $at) use ($actorId) {
            $state->requireStage(Stage::Assigned);

            if (! $state->verified || ! $this->store->activeAccount($state->officerId, Role::FieldOfficer)) {
                throw new WorkflowConflict('Verifikasi dan petugas aktif diperlukan untuk memulai proses.');
            }

            $this->store->setStatus($state->id, Status::InProgress, $at);
            $this->store->appendEvent($state->id, $actorId, Event::Started, $at, Status::Waiting, Status::InProgress);
        });
    }

    public function startProcessingByOfficer(int $id, int $actorId): void
    {
        $this->mutate($id, $actorId, Role::FieldOfficer, function (ComplaintState $state, DateTimeImmutable $at) use ($actorId) {
            $state->requireStage(Stage::Assigned);

            if (! $state->verified) {
                throw new WorkflowConflict('Pengaduan harus diverifikasi terlebih dahulu sebelum diproses.');
            }

            $this->store->setStatus($state->id, Status::InProgress, $at);
            $this->store->appendEvent($state->id, $actorId, Event::Started, $at, Status::Waiting, Status::InProgress);
        });
    }

    public function submitHandlingResult(int $id, int $actorId, string $action, string $result): void
    {
        $this->mutate($id, $actorId, Role::FieldOfficer, function (ComplaintState $state, DateTimeImmutable $at) use ($actorId, $action, $result) {
            $state->requireStage(Stage::InProgress);
            $this->store->createReport($state->assignmentId, $action, $result, $at);
            $this->store->appendEvent($state->id, $actorId, Event::ReportSubmitted, $at, reportVersion: 1);
        });
    }

    public function updateHandlingResult(int $id, int $actorId, int $version, string $action, string $result): void
    {
        $this->mutate($id, $actorId, Role::FieldOfficer, function (ComplaintState $state, DateTimeImmutable $at) use ($actorId, $version, $action, $result) {
            $state->requireStage(Stage::AwaitingReview);
            $state->requireReportVersion($version);
            $this->store->updateReport($state->reportId, $version + 1, $action, $result, $at);
            $this->store->appendEvent($state->id, $actorId, Event::ReportUpdated, $at, reportVersion: $version + 1);
        });
    }

    public function reviewHandlingResult(int $id, int $actorId, int $version): void
    {
        $this->mutate($id, $actorId, Role::Admin, function (ComplaintState $state, DateTimeImmutable $at) use ($actorId, $version) {
            $state->requireStage(Stage::AwaitingReview);
            $state->requireReportVersion($version);
            $this->store->reviewReport($state->reportId, $actorId, $at);
            $this->store->appendEvent($state->id, $actorId, Event::ReportReviewed, $at, reportVersion: $version);
        });
    }

    public function completeComplaint(int $id, int $actorId): void
    {
        $this->mutate($id, $actorId, Role::Admin, function (ComplaintState $state, DateTimeImmutable $at) use ($actorId) {
            $state->requireStage(Stage::Reviewed);
            $this->store->setStatus($state->id, Status::Completed, $at);
            $this->store->appendEvent($state->id, $actorId, Event::Completed, $at, Status::InProgress, Status::Completed);
        });
    }

    public function completeByOfficer(int $id, int $actorId): void
    {
        $this->mutate($id, $actorId, Role::FieldOfficer, function (ComplaintState $state, DateTimeImmutable $at) use ($actorId) {
            if (! in_array($state->stage(), [Stage::AwaitingReview, Stage::Reviewed], true)) {
                throw new WorkflowConflict('Simpan hasil penanganan terlebih dahulu sebelum menandai selesai.');
            }

            $this->store->setStatus($state->id, Status::Completed, $at);
            $this->store->appendEvent($state->id, $actorId, Event::Completed, $at, Status::InProgress, Status::Completed);
        });
    }

    private function mutate(int $id, int $actorId, Role $role, Closure $operation): void
    {
        $this->store->transaction(function () use ($id, $actorId, $role, $operation) {
            if (! $this->store->activeAccount($actorId, $role)) {
                throw new ComplaintUnavailable;
            }

            $state = $this->store->lockComplaint($id);

            if ($role === Role::FieldOfficer) {
                $state->requireOfficer($actorId);
            }

            $operation($state, $this->now());
        });
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
