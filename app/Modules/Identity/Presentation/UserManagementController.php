<?php

namespace App\Modules\Identity\Presentation;

use App\Models\User;
use App\Modules\Districts\Infrastructure\District;
use App\Modules\Identity\Domain\Role;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class UserManagementController
{
    private const SORTABLE_COLUMNS = ['id', 'name', 'username', 'role', 'is_active', 'created_at'];

    public function index(Request $request): View
    {
        $counts = User::query()
            ->selectRaw('role, count(*) as aggregate')
            ->groupBy('role')
            ->pluck('aggregate', 'role');

        return view('identity.users-index', [
            'roles' => Role::cases(),
            'initialSearch' => is_string($request->query('q')) ? trim($request->query('q')) : '',
            'initialRole' => is_string($request->query('role')) && Role::tryFrom($request->query('role')) ? $request->query('role') : '',
            'initialStatus' => in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : '',
            'summary' => $this->formatSummary($counts),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $draw = max(1, (int) $request->query('draw', 1));
        $start = max(0, (int) $request->query('start', 0));
        $requestedLength = (int) $request->query('length', 10);
        $length = in_array($requestedLength, [10, 20, 50, 100], true) ? $requestedLength : 10;

        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $requestedRole = $request->query('role');
        $role = is_string($requestedRole) ? Role::tryFrom($requestedRole) : null;
        $requestedStatus = $request->query('status');
        $status = in_array($requestedStatus, ['active', 'inactive'], true) ? $requestedStatus : null;

        $requestedSortBy = (string) $request->query('sort_by', 'id');
        $sortBy = in_array($requestedSortBy, self::SORTABLE_COLUMNS, true) ? $requestedSortBy : 'id';
        $sortDir = strtolower((string) $request->query('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $recordsTotal = User::query()->count();

        $filteredQuery = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($sub) => $sub->where('name', 'like', $like)->orWhere('username', 'like', $like));
            })
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->when($status !== null, fn ($query) => $query->where('is_active', $status === 'active'));

        $recordsFiltered = (clone $filteredQuery)->count();

        $rows = $filteredQuery
            ->with('district:id,code,name')
            ->orderBy($sortBy, $sortDir)
            ->orderByDesc('id')
            ->offset($start)
            ->limit($length)
            ->get(['id', 'name', 'username', 'role', 'district_id', 'is_active', 'created_at']);

        $currentUser = $request->user();
        $counts = User::query()
            ->selectRaw('role, count(*) as aggregate')
            ->groupBy('role')
            ->pluck('aggregate', 'role');

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'summary' => $this->formatSummary($counts),
            'data' => $rows->map(fn (User $managedUser): array => [
                'id' => $managedUser->id,
                'name' => $managedUser->name,
                'username' => $managedUser->username,
                'initial' => mb_strtoupper(mb_substr($managedUser->name, 0, 1)),
                'role' => $managedUser->role->value,
                'role_label' => $managedUser->role->label(),
                'district_id' => $managedUser->district_id,
                'district_name' => $managedUser->district?->name,
                'district_code' => $managedUser->district?->code,
                'district_edit_url' => $managedUser->district_id ? route('admin.districts.edit', $managedUser->district_id) : null,
                'is_active' => $managedUser->is_active,
                'is_self' => $currentUser->is($managedUser),
                'created_at' => $managedUser->created_at ? $managedUser->created_at->translatedFormat('d M Y') : '—',
                'edit_url' => route('superadmin.users.edit', $managedUser),
                'toggle_url' => route('superadmin.users.toggle-status', $managedUser),
            ])->all(),
        ]);
    }

    public function create(): View
    {
        return view('identity.users-form', [
            'managedUser' => null,
            'roles' => Role::cases(),
            'districts' => District::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeUsername($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/\A[a-z0-9._-]+\z/', 'unique:users,username'],
            'role' => ['required', Rule::enum(Role::class)],
            'district_id' => ['nullable', 'required_if:role,'.Role::FieldOfficer->value, 'integer', Rule::exists('districts', 'id')],
            'password' => ['required', 'string', 'min:6', 'max:128'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'district_id.required_if' => 'Pilih kecamatan wilayah tugas untuk Petugas Lapangan.',
        ]);

        $role = Role::from($data['role']);

        try {
            User::create([
                'name' => trim($data['name']),
                'username' => $data['username'],
                'role' => $role,
                'district_id' => ! empty($data['district_id']) ? (int) $data['district_id'] : null,
                'password' => $data['password'],
                'is_active' => $request->boolean('is_active', true),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }

        return to_route('superadmin.users.index')->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('identity.users-form', [
            'managedUser' => $user,
            'roles' => Role::cases(),
            'districts' => District::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->normalizeUsername($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/\A[a-z0-9._-]+\z/', Rule::unique('users', 'username')->ignore($user->id)],
            'role' => ['required', Rule::enum(Role::class)],
            'district_id' => ['nullable', 'required_if:role,'.Role::FieldOfficer->value, 'integer', Rule::exists('districts', 'id')],
            'password' => ['nullable', 'string', 'min:6', 'max:128'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'district_id.required_if' => 'Pilih kecamatan wilayah tugas untuk Petugas Lapangan.',
        ]);

        $newRole = Role::from($data['role']);
        $isActive = $request->boolean('is_active');
        $isSelf = $request->user()->is($user);

        if ($isSelf && $newRole !== Role::SuperAdmin) {
            throw ValidationException::withMessages(['role' => 'Peran akun Super Admin yang sedang digunakan tidak dapat diturunkan.']);
        }
        if ($isSelf && ! $isActive) {
            throw ValidationException::withMessages(['is_active' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan.']);
        }

        $payload = [
            'name' => trim($data['name']),
            'username' => $data['username'],
            'role' => $newRole,
            'district_id' => ! empty($data['district_id']) ? (int) $data['district_id'] : null,
            'is_active' => $isActive,
        ];

        if (is_string($data['password'] ?? null) && $data['password'] !== '') {
            $payload['password'] = $data['password'];
        }

        try {
            $user->update($payload);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }

        return to_route('superadmin.users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse|JsonResponse
    {
        if ($request->user()->is($user)) {
            $message = 'Akun yang sedang digunakan tidak dapat dinonaktifkan.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $message], 422)
                : back()->with('notice', $message);
        }

        $user->update(['is_active' => ! $user->is_active]);
        $message = $user->is_active
            ? "Akun {$user->name} berhasil diaktifkan kembali."
            : "Akun {$user->name} telah dinonaktifkan.";

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message, 'is_active' => $user->is_active])
            : back()->with('success', $message);
    }

    private function formatSummary($counts): array
    {
        return [
            'total' => (int) $counts->sum(),
            'admins' => (int) (($counts[Role::SuperAdmin->value] ?? 0) + ($counts[Role::Admin->value] ?? 0)),
            'officers' => (int) ($counts[Role::FieldOfficer->value] ?? 0),
            'customers' => (int) ($counts[Role::Customer->value] ?? 0),
        ];
    }

    private function normalizeUsername(Request $request): void
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
    }
}
