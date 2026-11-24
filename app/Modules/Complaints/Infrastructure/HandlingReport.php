<?php

namespace App\Modules\Complaints\Infrastructure;

use Illuminate\Database\Eloquent\Model;

class HandlingReport extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'submitted_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
            'version' => 'integer',
        ];
    }
}
