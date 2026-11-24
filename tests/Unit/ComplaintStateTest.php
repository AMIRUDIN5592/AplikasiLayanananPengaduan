<?php

namespace Tests\Unit;

use App\Modules\Complaints\Domain\ComplaintStage;
use App\Modules\Complaints\Domain\ComplaintState;
use App\Modules\Complaints\Domain\ComplaintStatus;
use App\Modules\Complaints\Domain\ComplaintUnavailable;
use App\Modules\Complaints\Domain\WorkflowConflict;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ComplaintStateTest extends TestCase
{
    #[DataProvider('stages')]
    public function test_it_derives_stage_from_the_persisted_facts(ComplaintState $state, ComplaintStage $expected): void
    {
        self::assertSame($expected, $state->stage());
        $state->requireStage($expected);
    }

    public static function stages(): array
    {
        return [
            [new ComplaintState(1, ComplaintStatus::Waiting, false, null, null, null, null, false), ComplaintStage::New],
            [new ComplaintState(1, ComplaintStatus::Waiting, true, null, null, null, null, false), ComplaintStage::Verified],
            [new ComplaintState(1, ComplaintStatus::Waiting, true, 2, 3, null, null, false), ComplaintStage::Assigned],
            [new ComplaintState(1, ComplaintStatus::InProgress, true, 2, 3, null, null, false), ComplaintStage::InProgress],
            [new ComplaintState(1, ComplaintStatus::InProgress, true, 2, 3, 4, 1, false), ComplaintStage::AwaitingReview],
            [new ComplaintState(1, ComplaintStatus::InProgress, true, 2, 3, 4, 2, true), ComplaintStage::Reviewed],
            [new ComplaintState(1, ComplaintStatus::Completed, true, 2, 3, 4, 2, true), ComplaintStage::Completed],
        ];
    }

    public function test_stale_report_version_is_rejected(): void
    {
        $state = new ComplaintState(1, ComplaintStatus::InProgress, true, 2, 3, 4, 2, false);
        $this->expectException(WorkflowConflict::class);

        $state->requireReportVersion(1);
    }

    public function test_other_officer_cannot_act(): void
    {
        $state = new ComplaintState(1, ComplaintStatus::InProgress, true, 2, 3, null, null, false);
        $this->expectException(ComplaintUnavailable::class);

        $state->requireOfficer(15);
    }
}
