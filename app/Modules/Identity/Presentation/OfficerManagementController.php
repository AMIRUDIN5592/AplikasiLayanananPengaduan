<?php

namespace App\Modules\Identity\Presentation;

use App\Models\User;
use App\Modules\Complaints\Domain\ComplaintStatus;
use App\Modules\Complaints\Infrastructure\ComplaintAssignment;
use App\Modules\Districts\Infrastructure\District;
use App\Modules\Identity\Domain\Role;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class OfficerManagementController
{
    private const SORTABLE_COLUMNS = ['id', 'name', 'username', 'is_active', 'created_at'];

    public function index(Request $request): View
    {
        $districtId = filter_var($request->query('district'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        return view('identity.officers-index', [
            'districts' => District::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
            'initialSearch' => is_string($request->query('q')) ? trim($request->query('q')) : '',
            'initialDistrict' => $districtId ? (string) $districtId : '',
            'initialStatus' => in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : '',
            'summary' => $this->summary(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $draw = max(1, (int) $request->query('draw', 1));
        $start = max(0, (int) $request->query('start', 0));
        $requestedLength = (int) $request->query('length', 10);
        $length = in_array($requestedLength, [10, 20, 50, 100], true) ? $requestedLength : 10;

        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $districtId = filter_var($request->query('district'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $requestedStatus = $request->query('status');
        $status = in_array($requestedStatus, ['active', 'inactive'], true) ? $requestedStatus : null;

        $requestedSortBy = (string) $request->query('sort_by', 'id');
        $sortBy = in_array($requestedSortBy, self::SORTABLE_COLUMNS, true) ? $requestedSortBy : 'id';
        $sortDir = strtolower((string) $request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $baseQuery = User::query()->where('role', Role::FieldOfficer->value);
        $recordsTotal = (clone $baseQuery)->count();

        $filteredQuery = (clone $baseQuery)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($sub) => $sub
                    ->where('name', 'like', $like)
                    ->orWhere('username', 'like', $like));
            })
            ->when($districtId, fn ($query) => $query->where('district_id', $districtId))
            ->when($status !== null, fn ($query) => $query->where('is_active', $status === 'active'));

        $recordsFiltered = (clone $filteredQuery)->count();

        $rows = $filteredQuery
            ->with('district:id,code,name')
            ->orderBy($sortBy, $sortDir)
            ->orderByDesc('id')
            ->offset($start)
            ->limit($length)
            ->get(['id', 'name', 'username', 'district_id', 'is_active', 'created_at']);

        $activeTaskCounts = $rows->isEmpty()
            ? collect()
            : ComplaintAssignment::query()
                ->whereIn('officer_id', $rows->pluck('id'))
                ->whereHas('complaint', fn ($query) => $query->where('status', '!=', ComplaintStatus::Completed->value))
                ->selectRaw('officer_id, count(*) as aggregate')
                ->groupBy('officer_id')
                ->pluck('aggregate', 'officer_id');

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'summary' => $this->summary(),
            'data' => $rows->map(fn (User $officer): array => [
                'id' => $officer->id,
                'name' => $officer->name,
                'username' => $officer->username,
                'initial' => mb_strtoupper(mb_substr($officer->name, 0, 1)),
                'district_id' => $officer->district_id,
                'district_name' => $officer->district?->name,
                'district_code' => $officer->district?->code,
                'district_edit_url' => $officer->district_id ? route('admin.districts.edit', $officer->district_id) : null,
                'active_tasks' => (int) ($activeTaskCounts[$officer->id] ?? 0),
                'is_active' => $officer->is_active,
                'created_at' => $officer->created_at ? $officer->created_at->translatedFormat('d M Y') : '—',
                'edit_url' => route('admin.officers.edit', $officer),
                'toggle_url' => route('admin.officers.toggle-status', $officer),
            ])->all(),
        ]);
    }

    public function create(): View
    {
        return view('identity.officers-form', [
            'officer' => null,
            'districts' => District::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeUsername($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/\A[a-z0-9._-]+\z/', 'unique:users,username'],
            'district_id' => ['required', 'integer', Rule::exists('districts', 'id')],
            'password' => ['required', 'string', 'min:6', 'max:128'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'district_id.required' => 'Pilih kecamatan wilayah tugas petugas.',
        ]);

        try {
            User::create([
                'name' => trim($data['name']),
                'username' => $data['username'],
                'role' => Role::FieldOfficer,
                'district_id' => (int) $data['district_id'],
                'password' => $data['password'],
                'is_active' => $request->boolean('is_active', true),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }

        return to_route('admin.officers.index')->with('success', 'Petugas lapangan baru berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        abort_unless($user->role === Role::FieldOfficer, 404);

        return view('identity.officers-form', [
            'officer' => $user,
            'districts' => District::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === Role::FieldOfficer, 404);

        $this->normalizeUsername($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/\A[a-z0-9._-]+\z/', Rule::unique('users', 'username')->ignore($user->id)],
            'district_id' => ['required', 'integer', Rule::exists('districts', 'id')],
            'password' => ['nullable', 'string', 'min:6', 'max:128'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'district_id.required' => 'Pilih kecamatan wilayah tugas petugas.',
        ]);

        $payload = [
            'name' => trim($data['name']),
            'username' => $data['username'],
            'district_id' => (int) $data['district_id'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (is_string($data['password'] ?? null) && $data['password'] !== '') {
            $payload['password'] = $data['password'];
        }

        try {
            $user->update($payload);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }

        return to_route('admin.officers.index')->with('success', 'Data petugas lapangan berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse|JsonResponse
    {
        abort_unless($user->role === Role::FieldOfficer, 404);

        $user->update(['is_active' => ! $user->is_active]);
        $message = $user->is_active
            ? "Petugas {$user->name} berhasil diaktifkan kembali."
            : "Petugas {$user->name} telah dinonaktifkan.";

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message, 'is_active' => $user->is_active])
            : back()->with('success', $message);
    }

    private function normalizeUsername(Request $request): void
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
    }

    private function summary(): array
    {
        $base = User::query()->where('role', Role::FieldOfficer->value);
        $total = (clone $base)->count();
        $active = (clone $base)->where('is_active', true)->count();
        $unassigned = (clone $base)->whereNull('district_id')->count();

        return [
            'total' => $total,
            'active' => $active,
            'inactive' => $total - $active,
            'unassigned' => $unassigned,
        ];
    }
}
