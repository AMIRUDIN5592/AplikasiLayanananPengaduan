<?php

namespace Tests\Feature;

use App\Modules\Complaints\Application\ComplaintWorkflow;
use App\Modules\Complaints\Domain\ComplaintEventType;
use App\Modules\Complaints\Domain\WorkflowConflict;
use App\Modules\Complaints\Infrastructure\Complaint;
use App\Modules\Identity\Domain\Role;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\MysqlTestCase;

final class ConcurrentComplaintTest extends MysqlTestCase
{
    protected bool $wrapInTransaction = false;

    public function test_parallel_requests_share_one_submission_and_one_assignment(): void
    {
        $customerId = $this->user()->id;
        $districtId = $this->district()->id;
        $token = (string) Str::uuid();

        $submit = static function () use ($customerId, $districtId, $token): array {
            $connectionId = self::guardConnection();
            $reference = app(ComplaintWorkflow::class)->submitComplaint(
                $customerId,
                $districtId,
                'Gangguan Uji Konkurensi',
                'Lokasi Uji',
                'Data sintetis untuk pengujian.',
                $token,
            );

            return [$connectionId, $reference];
        };

        [$first, $second] = Concurrency::driver('process')->run([$submit, $submit]);
        self::assertNotSame($first[0], $second[0]);
        self::assertSame($first[1], $second[1]);

        $complaint = Complaint::query()->where('customer_id', $customerId)->sole();
        $id = $complaint->id;
        $adminId = $this->user(Role::Admin)->id;
        $officerId = $this->user(Role::FieldOfficer, $districtId)->id;
        app(ComplaintWorkflow::class)->verifyComplaint($id, $adminId);

        $assign = static function () use ($id, $adminId, $officerId): string {
            self::guardConnection();
            try {
                app(ComplaintWorkflow::class)->assignOfficer($id, $adminId, $officerId);

                return 'assigned';
            } catch (WorkflowConflict) {
                return 'conflict';
            }
        };

        $results = Concurrency::driver('process')->run([$assign, $assign]);
        sort($results);

        self::assertSame(['assigned', 'conflict'], $results);
        self::assertSame(1, $complaint->assignment()->count());
        self::assertSame(
            [ComplaintEventType::Submitted, ComplaintEventType::Verified, ComplaintEventType::Assigned],
            $complaint->events->pluck('event_type')->all(),
        );
    }

    public static function guardConnection(): int
    {
        $server = DB::selectOne('SELECT DATABASE() AS db, CONNECTION_ID() AS connection_id');
        if (! app()->environment('testing') || $server->db !== 'sistem_pengaduan_test') {
            throw new RuntimeException('Worker wajib menggunakan database testing.');
        }

        return $server->connection_id;
    }
}
