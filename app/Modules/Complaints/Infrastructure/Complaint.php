<?php

namespace App\Modules\Complaints\Infrastructure;

use App\Models\User;
use App\Modules\Complaints\Domain\ComplaintState;
use App\Modules\Complaints\Domain\ComplaintStatus;
use App\Modules\Complaints\Domain\Coordinates;
use App\Modules\Districts\Infrastructure\District;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Complaint extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ComplaintStatus::class,
            'verified_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(ComplaintAssignment::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ComplaintEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function coordinates(): ?Coordinates
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return new Coordinates((float) $this->latitude, (float) $this->longitude);
    }

    public function workflowState(): ComplaintState
    {
        $report = $this->assignment?->report;

        return new ComplaintState(
            $this->id,
            $this->status,
            $this->verified_at !== null,
            $this->assignment?->id,
            $this->assignment?->officer_id,
            $report?->id,
            $report?->version,
            $report?->reviewed_at !== null,
            $this->district_id,
        );
    }
}
