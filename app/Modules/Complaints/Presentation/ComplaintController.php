<?php

namespace App\Modules\Complaints\Presentation;

use App\Models\User;
use App\Modules\Complaints\Domain\ComplaintStage;
use App\Modules\Complaints\Domain\ComplaintStatus;
use App\Modules\Complaints\Infrastructure\Complaint;
use App\Modules\Complaints\Infrastructure\ComplaintAssignment;
use App\Modules\Districts\Infrastructure\District;
use App\Modules\Identity\Domain\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ComplaintController
{
    private const LIST_COLUMNS = ['id', 'reference', 'district_id', 'disturbance_type', 'status', 'created_at'];

    private const COMPLAINT_SORT_COLUMNS = ['id', 'disturbance_type', 'status', 'created_at'];

    public function customerIndex(Request $request): View
    {
        $initialPayload = $this->buildCustomerPayload($request);

        return view('complaints.customer-index', [
            'statuses' => ComplaintStatus::cases(),
            'initialSearch' => is_string($request->query('q')) ? trim($request->query('q')) : '',
            'initialStatus' => is_string($request->query('status')) && ComplaintStatus::tryFrom($request->query('status')) ? $request->query('status') : '',
            'summary' => $initialPayload['summary'],
            'initialPayload' => $initialPayload,
        ]);
    }

    public function customerData(Request $request): JsonResponse
    {
        return response()->json($this->buildCustomerPayload($request));
    }

    public function customerShow(Request $request, string $reference): View
    {
        $complaint = Complaint::query()
            ->where('customer_id', $request->user()->id)
            ->where('reference', $reference)
            ->with(['district:id,name', 'events' => fn ($events) => $events->whereNotNull('to_status')])
            ->firstOrFail();
        Gate::authorize('view', $complaint);

        return view('complaints.customer-show', compact('complaint'));
    }

    public function adminIndex(Request $request): View
    {
        $initialPayload = $this->buildAdminPayload($request);
        $requestedStatus = $request->query('status');
        $status = is_string($requestedStatus) ? ComplaintStatus::tryFrom($requestedStatus) : null;
        $districtId = filter_var($request->query('district'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        return view('complaints.admin-index', [
            'statuses' => ComplaintStatus::cases(),
            'districts' => District::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
            'initialSearch' => is_string($request->query('q')) ? trim($request->query('q')) : '',
            'initialStatus' => $status?->value ?? '',
            'initialDistrict' => $districtId ? (string) $districtId : '',
            'summary' => $initialPayload['summary'],
            'initialPayload' => $initialPayload,
        ]);
    }

    public function adminData(Request $request): JsonResponse
    {
        return response()->json($this->buildAdminPayload($request));
    }

    public function adminProgress(string $reference): JsonResponse
    {
        $complaint = Complaint::query()->where('reference', $reference)
            ->with(['district:id,name', 'customer:id,name,username', 'assignment.officer:id,name,username', 'assignment.report', 'events.actor:id,name'])
            ->firstOrFail();
        Gate::authorize('view', $complaint);

        $stage = $complaint->workflowState()->stage();
        $stageRank = match ($stage) {
            ComplaintStage::New => 1,
            ComplaintStage::Verified => 2,
            ComplaintStage::Assigned => 3,
            ComplaintStage::InProgress => 4,
            ComplaintStage::AwaitingReview => 5,
            ComplaintStage::Reviewed => 6,
            ComplaintStage::Completed => 7,
        };
        $progressPercent = match ($stage) {
            ComplaintStage::New => 10,
            ComplaintStage::Verified => 28,
            ComplaintStage::Assigned => 45,
            ComplaintStage::InProgress => 62,
            ComplaintStage::AwaitingReview => 78,
            ComplaintStage::Reviewed => 90,
            ComplaintStage::Completed => 100,
        };

        $milestoneDefs = [
            [1, 'Verifikasi', 'Pemeriksaan awal laporan'],
            [2, 'Penugasan', 'Penunjukan petugas lapangan'],
            [3, 'Diproses', 'Penanganan di lapangan'],
            [5, 'Periksa Hasil', 'Review hasil pekerjaan'],
            [6, 'Selesai', 'Pengaduan ditutup'],
        ];

        $milestones = array_map(function (array $item, int $index) use ($stageRank): array {
            [$rank, $title, $desc] = $item;
            $isDone = $stageRank > $rank || $stageRank === 7;
            $isCurrent = ! $isDone && ($stageRank === $rank || ($rank === 3 && $stageRank === 4));

            return [
                'step' => $index + 1,
                'title' => $title,
                'description' => $desc,
                'state' => $isDone ? 'done' : ($isCurrent ? 'current' : 'pending'),
            ];
        }, $milestoneDefs, array_keys($milestoneDefs));

        $events = $complaint->events->values();
        $lastIdx = $events->count() - 1;
        $report = $complaint->assignment?->report;

        return response()->json([
            'reference' => $complaint->reference,
            'disturbance_type' => $complaint->disturbance_type,
            'district_name' => $complaint->district->name,
            'location' => $complaint->location,
            'customer_name' => $complaint->customer->name,
            'customer_username' => $complaint->customer->username,
            'status' => $complaint->status->value,
            'status_label' => $complaint->status->label(),
            'stage_label' => $stage->label(),
            'progress_percent' => $progressPercent,
            'created_at' => $this->formatDateTime($complaint->created_at),
            'completed_at' => $this->formatDateTime($complaint->completed_at),
            'show_url' => route('admin.complaints.show', $complaint->reference),
            'officer' => $complaint->assignment ? [
                'name' => $complaint->assignment->officer->name,
                'username' => $complaint->assignment->officer->username,
                'assigned_at' => $this->formatDateTime($complaint->assignment->assigned_at),
            ] : null,
            'report' => $report ? [
                'version' => $report->version,
                'action_taken' => $report->action_taken,
                'result' => $report->result,
                'updated_at' => $this->formatDateTime($report->updated_at),
                'reviewed_at' => $report->reviewed_at ? $this->formatDateTime($report->reviewed_at) : null,
            ] : null,
            'milestones' => $milestones,
            'events' => $events->map(fn ($event, int $idx): array => [
                'id' => $event->id,
                'title' => $event->event_type->label(),
                'occurred_at' => $this->formatDateTime($event->occurred_at),
                'actor_name' => $event->actor?->name ?? 'Sistem',
                'from_status' => $event->from_status?->label(),
                'to_status' => $event->to_status?->label(),
                'report_version' => $event->report_version,
                'is_latest' => $idx === $lastIdx,
            ])->all(),
        ]);
    }

    public function adminShow(string $reference): View
    {
        $complaint = Complaint::query()->where('reference', $reference)
            ->with(['district:id,name', 'customer:id,name,username', 'assignment.officer:id,name,is_active', 'assignment.report', 'events.actor:id,name'])
            ->firstOrFail();
        Gate::authorize('view', $complaint);

        $stage = $complaint->workflowState()->stage();
        $officers = $stage === ComplaintStage::Verified
            ? User::query()
                ->where('role', Role::FieldOfficer->value)
                ->where('is_active', true)
                ->where('district_id', $complaint->district_id)
                ->with('district:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'username', 'district_id'])
            : collect();

        return view('complaints.admin-show', compact('complaint', 'stage', 'officers'));
    }

    public function officerIndex(Request $request): View
    {
        $history = $request->query('tab') === 'riwayat';
        $initialPayload = $this->buildOfficerPayload($request);

        return view('complaints.officer-index', [
            'history' => $history,
            'initialTab' => $history ? 'riwayat' : 'aktif',
            'initialSearch' => is_string($request->query('q')) ? trim($request->query('q')) : '',
            'summary' => $initialPayload['summary'],
            'initialPayload' => $initialPayload,
        ]);
    }

    public function officerData(Request $request): JsonResponse
    {
        return response()->json($this->buildOfficerPayload($request));
    }

    public function officerShow(Request $request, string $reference): View
    {
        $complaint = Complaint::query()->where('reference', $reference)
            ->whereHas('assignment', fn ($query) => $query->where('officer_id', $request->user()->id))
            ->with(['district:id,name', 'assignment.report'])
            ->firstOrFail();
        Gate::authorize('handle', $complaint);

        return view('complaints.officer-show', compact('complaint'));
    }

    /** @return array<string, mixed> */
    private function buildCustomerPayload(Request $request): array
    {
        $userId = $request->user()->id;
        $draw = max(1, (int) $request->query('draw', 1));
        $start = max(0, (int) $request->query('start', 0));
        $requestedLength = (int) $request->query('length', 10);
        $length = in_array($requestedLength, [10, 20, 50, 100], true) ? $requestedLength : 10;

        $search = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $requestedStatus = $request->query('status');
        $status = is_string($requestedStatus) ? ComplaintStatus::tryFrom($requestedStatus) : null;

        $requestedSortBy = (string) $request->query('sort_by', 'created_at');
        $sortBy = in_array($requestedSortBy, self::COMPLAINT_SORT_COLUMNS, true) ? $requestedSortBy : 'created_at';
        $sortDir = strtolower((string) $request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $baseQuery = Complaint::query()->where('customer_id', $userId);
        $recordsTotal = (clone $baseQuery)->count();

        $filteredQuery = (clone $baseQuery)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($sub) => $sub
                    ->where('disturbance_type', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('location', 'like', $like));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value));

        $recordsFiltered = (clone $filteredQuery)->count();

        $rows = $filteredQuery
            ->with('district:id,name')
            ->orderBy($sortBy, $sortDir)
            ->orderByDesc('id')
            ->offset($start)
            ->limit($length)
            ->get([...self::LIST_COLUMNS, 'location']);

        $counts = (clone $baseQuery)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'summary' => [
                'total' => (int) $counts->sum(),
                'waiting' => (int) ($counts[ComplaintStatus::Waiting->value] ?? 0),
                'in_progress' => (int) ($counts[ComplaintStatus::InProgress->value] ?? 0),
                'completed' => (int) ($counts[ComplaintStatus::Completed->value] ?? 0),
            ],
            'data' => $rows->map(fn (Complaint $complaint): array => [
                'id' => $complaint->id,
                'reference' => $complaint->reference,
                'disturbance_type' => $complaint->disturbance_type,
                'location' => $complaint->location,
                'district_name' => $complaint->district->name,
                'status' => $complaint->status->value,
                'status_label' => $complaint->status->label(),
                'created_at' => $this->formatDate($complaint->created_at),
                'show_url' => route('customer.complaints.show', $complaint->reference),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function buildAdminPayload(Request $request): array
    {
        $draw = max(1, (int) $request->query('draw', 1));
        $start = max(0, (int) $request->query('start', 0));
        $requestedLength = (int) $request->query('length', 10);
        $length = in_array($requestedLength, [10, 20, 50, 100], true) ? $requestedLength : 10;

        $search = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $requestedStatus = $request->query('status');
        $status = is_string($requestedStatus) ? ComplaintStatus::tryFrom($requestedStatus) : null;
        $districtId = filter_var($request->query('district'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        $requestedSortBy = (string) $request->query('sort_by', 'created_at');
        $sortBy = in_array($requestedSortBy, self::COMPLAINT_SORT_COLUMNS, true) ? $requestedSortBy : 'created_at';
        $sortDir = strtolower((string) $request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $recordsTotal = Complaint::query()->count();

        $filteredQuery = Complaint::query()
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($sub) => $sub
                    ->where('disturbance_type', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('location', 'like', $like));
            })
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($districtId, fn ($query) => $query->where('district_id', $districtId));

        $recordsFiltered = (clone $filteredQuery)->count();

        $rows = $filteredQuery
            ->with(['district:id,name', 'assignment.officer:id,name', 'assignment.report:id,assignment_id,reviewed_at'])
            ->orderBy($sortBy, $sortDir)
            ->orderByDesc('id')
            ->offset($start)
            ->limit($length)
            ->get([...self::LIST_COLUMNS, 'verified_at']);

        $counts = Complaint::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'summary' => [
                'total' => (int) $counts->sum(),
                'waiting' => (int) ($counts[ComplaintStatus::Waiting->value] ?? 0),
                'in_progress' => (int) ($counts[ComplaintStatus::InProgress->value] ?? 0),
                'completed' => (int) ($counts[ComplaintStatus::Completed->value] ?? 0),
            ],
            'data' => $rows->map(function (Complaint $complaint): array {
                $stage = $complaint->workflowState()->stage();
                $actionLabel = match ($stage) {
                    ComplaintStage::New => 'Verifikasi',
                    ComplaintStage::Verified => 'Tugaskan',
                    ComplaintStage::Assigned => 'Mulai Proses',
                    ComplaintStage::AwaitingReview => 'Periksa Hasil',
                    ComplaintStage::Reviewed => 'Selesaikan',
                    default => 'Detail',
                };

                return [
                    'id' => $complaint->id,
                    'reference' => $complaint->reference,
                    'disturbance_type' => $complaint->disturbance_type,
                    'district_name' => $complaint->district->name,
                    'district_edit_url' => route('admin.districts.edit', $complaint->district_id),
                    'status' => $complaint->status->value,
                    'status_label' => $complaint->status->label(),
                    'stage_label' => $stage->label(),
                    'officer_name' => $complaint->assignment?->officer?->name ?? '—',
                    'created_at' => $this->formatDate($complaint->created_at),
                    'show_url' => route('admin.complaints.show', $complaint->reference),
                    'progress_url' => route('admin.complaints.progress', $complaint->reference),
                    'action_label' => $actionLabel,
                    'is_primary_action' => in_array($stage, [
                        ComplaintStage::New,
                        ComplaintStage::Verified,
                        ComplaintStage::Assigned,
                        ComplaintStage::AwaitingReview,
                        ComplaintStage::Reviewed,
                    ], true),
                ];
            })->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function buildOfficerPayload(Request $request): array
    {
        $officerId = $request->user()->id;
        $history = $request->query('tab') === 'riwayat';
        $draw = max(1, (int) $request->query('draw', 1));
        $start = max(0, (int) $request->query('start', 0));
        $requestedLength = (int) $request->query('length', 10);
        $length = in_array($requestedLength, [10, 20, 50, 100], true) ? $requestedLength : 10;

        $search = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $sortDir = strtolower((string) $request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $baseQuery = ComplaintAssignment::query()
            ->where('officer_id', $officerId)
            ->whereHas('complaint', fn ($query) => $query->where('status', $history ? '=' : '!=', ComplaintStatus::Completed->value));

        $recordsTotal = (clone $baseQuery)->count();

        $filteredQuery = (clone $baseQuery)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->whereHas('complaint', fn ($sub) => $sub
                    ->where('location', 'like', $like)
                    ->orWhere('disturbance_type', 'like', $like)
                    ->orWhere('reference', 'like', $like));
            });

        $recordsFiltered = (clone $filteredQuery)->count();

        $rows = $filteredQuery
            ->with(['complaint' => fn ($query) => $query->select([...self::LIST_COLUMNS, 'location'])->with('district:id,name')])
            ->orderBy('assigned_at', $sortDir)
            ->orderByDesc('id')
            ->offset($start)
            ->limit($length)
            ->get();

        $counts = Complaint::query()
            ->whereHas('assignment', fn ($query) => $query->where('officer_id', $officerId))
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'summary' => [
                'active' => (int) (($counts[ComplaintStatus::Waiting->value] ?? 0) + ($counts[ComplaintStatus::InProgress->value] ?? 0)),
                'waiting' => (int) ($counts[ComplaintStatus::Waiting->value] ?? 0),
                'in_progress' => (int) ($counts[ComplaintStatus::InProgress->value] ?? 0),
                'completed' => (int) ($counts[ComplaintStatus::Completed->value] ?? 0),
            ],
            'data' => $rows->map(function (ComplaintAssignment $assignment): array {
                $complaint = $assignment->complaint;

                return [
                    'id' => $assignment->id,
                    'reference' => $complaint->reference,
                    'location' => $complaint->location,
                    'disturbance_type' => $complaint->disturbance_type,
                    'district_name' => $complaint->district->name,
                    'status' => $complaint->status->value,
                    'status_label' => $complaint->status->label(),
                    'assigned_at' => $this->formatDate($assignment->assigned_at),
                    'show_url' => route('officer.tasks.show', $complaint->reference),
                ];
            })->all(),
        ];
    }

    private function formatDate($value): string
    {
        if (! $value) {
            return '—';
        }

        return $value->copy()->timezone(config('app.service_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y');
    }

    private function formatDateTime($value): string
    {
        if (! $value) {
            return '—';
        }

        return $value->copy()->timezone(config('app.service_timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i');
    }
}
