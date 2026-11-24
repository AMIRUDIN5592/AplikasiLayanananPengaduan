<?php

namespace App\Modules\Complaints\Infrastructure;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ComplaintAssignment extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['assigned_at' => 'immutable_datetime'];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'officer_id');
    }

    public function report(): HasOne
    {
        return $this->hasOne(HandlingReport::class, 'assignment_id');
    }
}
