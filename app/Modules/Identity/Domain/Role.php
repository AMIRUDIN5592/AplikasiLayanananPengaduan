<?php

namespace App\Modules\Identity\Domain;

enum Role: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case FieldOfficer = 'field_officer';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Pelanggan',
            self::Admin => 'Admin',
            self::FieldOfficer => 'Petugas Lapangan',
        };
    }

    public function home(): string
    {
        return match ($this) {
            self::Customer => 'customer.complaints.index',
            self::Admin => 'admin.complaints.index',
            self::FieldOfficer => 'officer.tasks.index',
        };
    }
}
