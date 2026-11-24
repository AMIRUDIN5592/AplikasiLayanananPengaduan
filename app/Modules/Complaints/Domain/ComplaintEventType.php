<?php

namespace App\Modules\Complaints\Domain;

enum ComplaintEventType: string
{
    case Submitted = 'complaint_submitted';
    case Verified = 'complaint_verified';
    case Assigned = 'officer_assigned';
    case Started = 'processing_started';
    case ReportSubmitted = 'handling_result_submitted';
    case ReportUpdated = 'handling_result_updated';
    case ReportReviewed = 'handling_result_reviewed';
    case Completed = 'complaint_completed';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Pengaduan dikirim',
            self::Verified => 'Pengaduan diverifikasi',
            self::Assigned => 'Petugas ditugaskan',
            self::Started => 'Penanganan dimulai',
            self::ReportSubmitted => 'Hasil penanganan dikirim',
            self::ReportUpdated => 'Hasil penanganan diperbarui',
            self::ReportReviewed => 'Hasil penanganan diperiksa',
            self::Completed => 'Pengaduan diselesaikan',
        };
    }
}
