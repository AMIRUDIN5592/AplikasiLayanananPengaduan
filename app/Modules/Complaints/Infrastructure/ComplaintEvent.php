<?php

namespace App\Modules\Complaints\Infrastructure;

use App\Models\User;
use App\Modules\Complaints\Domain\ComplaintEventType;
use App\Modules\Complaints\Domain\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintEvent extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'event_type' => ComplaintEventType::class,
            'from_status' => ComplaintStatus::class,
            'to_status' => ComplaintStatus::class,
            'occurred_at' => 'immutable_datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
