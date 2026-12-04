<?php

namespace App\Modules\Complaints\Presentation;

use App\Modules\Complaints\Application\ComplaintWorkflow;
use App\Modules\Complaints\Domain\Coordinates;
use App\Modules\Complaints\Domain\WorkflowConflict;
use App\Modules\Complaints\Infrastructure\Complaint;
use App\Modules\Districts\Infrastructure\District;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class CreateComplaintForm extends Component
{
    #[Locked]
    public string $submissionToken;

    public string $districtId = '';

    public string $disturbanceType = '';

    public string $location = '';

    public string $locationMode = 'manual';

    public ?string $latitude = null;

    public ?string $longitude = null;

    public string $description = '';

    public function mount(): void
    {
        Gate::authorize('create', Complaint::class);
        $this->submissionToken = (string) Str::uuid();

        $userDistrictId = auth()->user()?->district_id;
        if ($userDistrictId && District::query()->active()->whereKey($userDistrictId)->exists()) {
            $this->districtId = (string) $userDistrictId;
        }
    }

    public function save(ComplaintWorkflow $workflow): void
    {
        Gate::authorize('create', Complaint::class);
        $this->resetErrorBag();
        $this->disturbanceType = trim($this->disturbanceType);
        $this->location = trim($this->location);
        $this->description = trim($this->description);

        $data = $this->validate([
            'submissionToken' => ['required', 'uuid'],
            'districtId' => ['required', 'integer', 'min:1'],
            'disturbanceType' => ['required', 'string', 'max:100'],
            'locationMode' => ['required', 'in:manual,device'],
            'location' => ['required_if:locationMode,manual', 'nullable', 'string', 'max:255'],
            'latitude' => ['exclude_unless:locationMode,device', 'required', 'numeric', 'between:-90,90'],
            'longitude' => ['exclude_unless:locationMode,device', 'required', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $coordinates = $data['locationMode'] === 'device'
            ? new Coordinates((float) $data['latitude'], (float) $data['longitude'])
            : null;

        try {
            $reference = $workflow->submitComplaint(
                auth()->id(),
                (int) $data['districtId'],
                $data['disturbanceType'],
                $this->location !== '' ? $this->location : 'Lokasi perangkat',
                $data['description'],
                $data['submissionToken'],
                $coordinates,
            );
        } catch (WorkflowConflict $conflict) {
            $this->addError($conflict->field, $conflict->getMessage());

            return;
        }

        session()->flash('success', 'Pengaduan berhasil dikirim.');
        $this->redirectRoute('customer.complaints.show', ['reference' => $reference]);
    }

    public function render(): View
    {
        Gate::authorize('create', Complaint::class);

        return view('livewire.create-complaint-form', [
            'districts' => District::query()->active()->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }
}
