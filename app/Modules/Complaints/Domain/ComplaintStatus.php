<?php

namespace App\Modules\Complaints\Domain;

enum ComplaintStatus: string
{
    case Waiting = 'waiting';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Menunggu',
            self::InProgress => 'Diproses',
            self::Completed => 'Selesai',
        };
    }
}
