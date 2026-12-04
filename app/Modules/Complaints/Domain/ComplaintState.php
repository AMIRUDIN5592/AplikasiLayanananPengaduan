<?php

namespace App\Modules\Complaints\Domain;

final readonly class ComplaintState
{
    public function __construct(
        public int $id,
        public ComplaintStatus $status,
        public bool $verified,
        public ?int $assignmentId,
        public ?int $officerId,
        public ?int $reportId,
        public ?int $reportVersion,
        public bool $reviewed,
        public ?int $districtId = null,
    ) {}

    public function stage(): ComplaintStage
    {
        return match ($this->status) {
            ComplaintStatus::Waiting => match (true) {
                $this->assignmentId !== null => ComplaintStage::Assigned,
                $this->verified => ComplaintStage::Verified,
                default => ComplaintStage::New,
            },
            ComplaintStatus::InProgress => match (true) {
                $this->reviewed => ComplaintStage::Reviewed,
                $this->reportId !== null => ComplaintStage::AwaitingReview,
                default => ComplaintStage::InProgress,
            },
            ComplaintStatus::Completed => ComplaintStage::Completed,
        };
    }

    public function requireStage(ComplaintStage $stage): void
    {
        if ($this->stage() !== $stage) {
            throw new WorkflowConflict;
        }
    }

    public function requireReportVersion(int $version): void
    {
        if ($this->reportVersion !== $version) {
            throw new WorkflowConflict('Hasil penanganan sudah diperbarui. Buka versi terbaru sebelum melanjutkan.');
        }
    }

    public function requireOfficer(int $actorId): void
    {
        if ($this->officerId !== $actorId) {
            throw new ComplaintUnavailable;
        }
    }
}
