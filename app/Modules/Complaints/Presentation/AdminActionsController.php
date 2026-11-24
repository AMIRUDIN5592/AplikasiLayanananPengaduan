<?php

namespace App\Modules\Complaints\Presentation;

use App\Modules\Complaints\Application\ComplaintWorkflow;
use App\Modules\Complaints\Domain\WorkflowConflict;
use App\Modules\Complaints\Infrastructure\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class AdminActionsController
{
    public function __construct(private ComplaintWorkflow $workflow) {}

    public function __invoke(Request $request, Complaint $complaint, string $action): RedirectResponse
    {
        Gate::authorize('manage', $complaint);
        $actorId = $request->user()->id;
        $id = $complaint->id;

        try {
            $message = match ($action) {
                'verifikasi' => $this->verify($id, $actorId),
                'tugaskan' => $this->assign($request, $id, $actorId),
                'mulai' => $this->start($id, $actorId),
                'periksa' => $this->review($request, $id, $actorId),
                'selesaikan' => $this->complete($id, $actorId),
                default => abort(404),
            };
        } catch (WorkflowConflict $conflict) {
            throw ValidationException::withMessages([$conflict->field => $conflict->getMessage()]);
        }

        return to_route('admin.complaints.show', $complaint->reference)->with('success', $message);
    }

    private function verify(int $id, int $actorId): string
    {
        $this->workflow->verifyComplaint($id, $actorId);

        return 'Pengaduan berhasil diverifikasi.';
    }

    private function assign(Request $request, int $id, int $actorId): string
    {
        $data = $request->validate(['officer_id' => ['required', 'integer', 'min:1']]);
        $this->workflow->assignOfficer($id, $actorId, (int) $data['officer_id']);

        return 'Penugasan berhasil disimpan.';
    }

    private function start(int $id, int $actorId): string
    {
        $this->workflow->startProcessing($id, $actorId);

        return 'Status pengaduan berubah menjadi Diproses.';
    }

    private function review(Request $request, int $id, int $actorId): string
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $this->workflow->reviewHandlingResult($id, $actorId, (int) $data['version']);

        return 'Pemeriksaan hasil penanganan tercatat.';
    }

    private function complete(int $id, int $actorId): string
    {
        $this->workflow->completeComplaint($id, $actorId);

        return 'Pengaduan ditandai Selesai.';
    }
}
