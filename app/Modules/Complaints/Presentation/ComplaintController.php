<?php

namespace App\Modules\Complaints\Presentation;

use App\Models\User;
use App\Modules\Complaints\Domain\ComplaintStage;
use App\Modules\Complaints\Domain\ComplaintStatus;
use App\Modules\Complaints\Infrastructure\Complaint;
use App\Modules\Complaints\Infrastructure\ComplaintAssignment;
use App\Modules\Districts\Infrastructure\District;
use App\Modules\Identity\Domain\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ComplaintController
{
    private const LIST_COLUMNS = ['id', 'reference', 'district_id', 'disturbance_type', 'status', 'created_at'];

    public function customerIndex(Request $request): View
    {
        $userId = $request->user()->id;
        $counts = Complaint::query()
            ->where('customer_id', $userId)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('complaints.customer-index', [
            'complaints' => Complaint::query()
                ->where('customer_id', $userId)
                ->with('district:id,name')
                ->orderByDesc('created_at')->orderByDesc('id')
                ->paginate(15, self::LIST_COLUMNS),
            'summary' => [
                'total' => (int) $counts->sum(),
                'waiting' => (int) ($counts[ComplaintStatus::Waiting->value] ?? 0),
                'in_progress' => (int) ($counts[ComplaintStatus::InProgress->value] ?? 0),
                'completed' => (int) ($counts[ComplaintStatus::Completed->value] ?? 0),
            ],
        ]);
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
        $requestedStatus = $request->query('status');
        $status = is_string($requestedStatus) ? ComplaintStatus::tryFrom($requestedStatus) : null;
        $districtId = filter_var($request->query('district'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        $complaints = Complaint::query()
            ->with(['district:id,name', 'assignment.officer:id,name', 'assignment.report:id,assignment_id,reviewed_at'])
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($districtId, fn ($query) => $query->where('district_id', $districtId))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(25, [...self::LIST_COLUMNS, 'verified_at'])
            ->withQueryString();

        $counts = Complaint::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('complaints.admin-index', [
            'complaints' => $complaints,
            'statuses' => ComplaintStatus::cases(),
            'districts' => District::query()->orderBy('name')->get(['id', 'name', 'is_active']),
            'status' => $status,
            'districtId' => $districtId,
            'summary' => [
                'total' => (int) $counts->sum(),
                'waiting' => (int) ($counts[ComplaintStatus::Waiting->value] ?? 0),
                'in_progress' => (int) ($counts[ComplaintStatus::InProgress->value] ?? 0),
                'completed' => (int) ($counts[ComplaintStatus::Completed->value] ?? 0),
            ],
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
            ? User::query()->where('role', Role::FieldOfficer->value)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'username'])
            : collect();

        return view('complaints.admin-show', compact('complaint', 'stage', 'officers'));
    }

    public function officerIndex(Request $request): View
    {
        $history = $request->query('tab') === 'riwayat';

        $officerId = $request->user()->id;
        $assignments = ComplaintAssignment::query()
            ->where('officer_id', $officerId)
            ->whereHas('complaint', fn ($query) => $query->where('status', $history ? '=' : '!=', ComplaintStatus::Completed->value))
            ->with(['complaint' => fn ($query) => $query->select([...self::LIST_COLUMNS, 'location'])->with('district:id,name')])
            ->orderByDesc('assigned_at')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        $counts = Complaint::query()
            ->whereHas('assignment', fn ($query) => $query->where('officer_id', $officerId))
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $summary = [
            'active' => (int) (($counts[ComplaintStatus::Waiting->value] ?? 0) + ($counts[ComplaintStatus::InProgress->value] ?? 0)),
            'waiting' => (int) ($counts[ComplaintStatus::Waiting->value] ?? 0),
            'in_progress' => (int) ($counts[ComplaintStatus::InProgress->value] ?? 0),
            'completed' => (int) ($counts[ComplaintStatus::Completed->value] ?? 0),
        ];

        return view('complaints.officer-index', compact('assignments', 'history', 'summary'));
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
}
