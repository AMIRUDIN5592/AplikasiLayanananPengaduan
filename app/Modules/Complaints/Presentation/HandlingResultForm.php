<?php

namespace App\Modules\Complaints\Presentation;

use App\Modules\Complaints\Application\ComplaintWorkflow;
use App\Modules\Complaints\Domain\ComplaintStage;
use App\Modules\Complaints\Domain\WorkflowConflict;
use App\Modules\Complaints\Infrastructure\Complaint;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class HandlingResultForm extends Component
{
    #[Locked]
    public string $reference;

    #[Locked]
    public ?int $version = null;

    public string $actionTaken = '';

    public string $result = '';

    public function mount(string $reference): void
    {
        $this->reference = $reference;
        $complaint = $this->complaint();
        $report = $complaint->assignment->report;
        $this->version = $report?->version;
        $this->actionTaken = $report?->action_taken ?? '';
        $this->result = $report?->result ?? '';
    }

    public function save(ComplaintWorkflow $workflow): void
    {
        $complaint = $this->complaint();
        $this->resetErrorBag();
        $this->actionTaken = trim($this->actionTaken);
        $this->result = trim($this->result);

        $data = $this->validate([
            'actionTaken' => ['required', 'string', 'max:2000'],
            'result' => ['required', 'string', 'max:2000'],
        ]);

        try {
            if ($this->version === null) {
                $workflow->submitHandlingResult($complaint->id, auth()->id(), $data['actionTaken'], $data['result']);
            } else {
                $workflow->updateHandlingResult($complaint->id, auth()->id(), $this->version, $data['actionTaken'], $data['result']);
            }
        } catch (WorkflowConflict $conflict) {
            $this->addError($conflict->field, $conflict->getMessage());

            return;
        }

        session()->flash('success', 'Hasil penanganan tersimpan. Anda dapat menandai tugas selesai atau menunggu pemeriksaan admin.');
        $this->redirectRoute('officer.tasks.show', ['reference' => $this->reference]);
    }

    public function render(): View
    {
        $complaint = $this->complaint();
        $stage = $complaint->workflowState()->stage();

        return view('livewire.handling-result-form', [
            'editable' => in_array($stage, [ComplaintStage::InProgress, ComplaintStage::AwaitingReview], true),
        ]);
    }

    private function complaint(): Complaint
    {
        $complaint = Complaint::query()->where('reference', $this->reference)
            ->whereHas('assignment', fn ($query) => $query->where('officer_id', auth()->id()))
            ->with('assignment.report')
            ->firstOrFail();

        Gate::authorize('handle', $complaint);

        return $complaint;
    }
}
