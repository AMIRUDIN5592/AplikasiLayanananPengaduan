<?php

namespace App\Modules\Complaints\Domain;

enum ComplaintStage
{
    case New;
    case Verified;
    case Assigned;
    case InProgress;
    case AwaitingReview;
    case Reviewed;
    case Completed;

    public function label(): string
    {
        return match ($this) {
            self::New => 'Perlu verifikasi',
            self::Verified => 'Perlu penugasan',
            self::Assigned => 'Siap diproses',
            self::InProgress => 'Penanganan berlangsung',
            self::AwaitingReview => 'Perlu pemeriksaan',
            self::Reviewed => 'Siap diselesaikan',
            self::Completed => 'Sudah ditutup',
        };
    }
}
