<?php

namespace App\Modules\Complaints\Presentation;

use App\Modules\Complaints\Application\ComplaintWorkflow;
use App\Modules\Complaints\Domain\WorkflowConflict;
use App\Modules\Complaints\Infrastructure\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class OfficerActionsController
{
    public function __construct(private ComplaintWorkflow $workflow) {}

    public function __invoke(Request $request, Complaint $complaint, string $action): RedirectResponse
    {
        $complaint->loadMissing('assignment');
        Gate::authorize('handle', $complaint);

        $actorId = $request->user()->id;

        try {
            $message = match ($action) {
                'mulai' => $this->start($complaint->id, $actorId),
                'selesaikan' => $this->complete($complaint->id, $actorId),
                default => abort(404),
            };
        } catch (WorkflowConflict $conflict) {
            throw ValidationException::withMessages([$conflict->field => $conflict->getMessage()]);
        }

        return to_route('officer.tasks.show', $complaint->reference)->with('success', $message);
    }

    private function start(int $id, int $actorId): string
    {
        $this->workflow->startProcessingByOfficer($id, $actorId);

        return 'Penanganan dimulai. Status pengaduan berubah menjadi Diproses.';
    }

    private function complete(int $id, int $actorId): string
    {
        $this->workflow->completeByOfficer($id, $actorId);

        return 'Tugas selesai. Status pengaduan berubah menjadi Selesai.';
    }
}
