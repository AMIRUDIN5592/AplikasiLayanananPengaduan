<?php

namespace App\Modules\Districts\Presentation;

use App\Modules\Districts\Infrastructure\District;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class DistrictController
{
    private const SORTABLE_COLUMNS = ['id', 'code', 'name', 'is_active', 'created_at'];

    public function index(Request $request): View
    {
        return view('districts.index', [
            'initialSearch' => is_string($request->query('q')) ? trim($request->query('q')) : '',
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
        $requestedStatus = $request->query('status');
        $status = in_array($requestedStatus, ['active', 'inactive'], true) ? $requestedStatus : null;

        $requestedSortBy = (string) $request->query('sort_by', 'name');
        $sortBy = in_array($requestedSortBy, self::SORTABLE_COLUMNS, true) ? $requestedSortBy : 'name';
        $sortDir = strtolower((string) $request->query('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $recordsTotal = District::query()->count();

        $filteredQuery = District::query()
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($sub) => $sub->where('name', 'like', $like)->orWhere('code', 'like', $like));
            })
            ->when($status !== null, fn ($query) => $query->where('is_active', $status === 'active'));

        $recordsFiltered = (clone $filteredQuery)->count();

        $rows = $filteredQuery
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id')
            ->offset($start)
            ->limit($length)
            ->get(['id', 'code', 'name', 'is_active', 'created_at']);

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'summary' => $this->summary(),
            'data' => $rows->map(fn (District $district): array => [
                'id' => $district->id,
                'code' => $district->code,
                'name' => $district->name,
                'is_active' => $district->is_active,
                'created_at' => $district->created_at ? $district->created_at->translatedFormat('d M Y') : '—',
                'edit_url' => route('admin.districts.edit', $district),
                'toggle_url' => route('admin.districts.toggle-status', $district),
                'complaints_url' => route('admin.complaints.index', ['district' => $district->id]),
            ])->all(),
        ]);
    }

    public function create(): View
    {
        return view('districts.form', ['district' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeCode($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'min:2', 'max:32', 'regex:/\A[A-Z0-9._-]+\z/', 'unique:districts,code'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            District::create([
                'code' => $data['code'],
                'name' => trim($data['name']),
                'is_active' => $request->boolean('is_active', true),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Kode kecamatan sudah digunakan.']);
        }

        return to_route('admin.districts.index')->with('success', 'Kecamatan baru berhasil ditambahkan.');
    }

    public function edit(District $district): View
    {
        return view('districts.form', ['district' => $district]);
    }

    public function update(Request $request, District $district): RedirectResponse
    {
        $this->normalizeCode($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'min:2', 'max:32', 'regex:/\A[A-Z0-9._-]+\z/', Rule::unique('districts', 'code')->ignore($district->id)],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $district->update([
                'code' => $data['code'],
                'name' => trim($data['name']),
                'is_active' => $request->boolean('is_active'),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'Kode kecamatan sudah digunakan.']);
        }

        return to_route('admin.districts.index')->with('success', 'Data kecamatan berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, District $district): RedirectResponse|JsonResponse
    {
        $district->update(['is_active' => ! $district->is_active]);
        $message = $district->is_active
            ? "Kecamatan {$district->name} diaktifkan kembali."
            : "Kecamatan {$district->name} dinonaktifkan.";

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message, 'is_active' => $district->is_active])
            : back()->with('success', $message);
    }

    private function normalizeCode(Request $request): void
    {
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }
    }

    private function summary(): array
    {
        $total = District::query()->count();
        $active = District::query()->where('is_active', true)->count();

        return [
            'total' => $total,
            'active' => $active,
            'inactive' => $total - $active,
        ];
    }
}
