<?php

namespace App\Modules\Identity\Domain;

enum Role: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case FieldOfficer = 'field_officer';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Pelanggan',
            self::Admin => 'Admin',
            self::FieldOfficer => 'Petugas Lapangan',
            self::SuperAdmin => 'Super Admin',
        };
    }

    public function home(): string
    {
        return match ($this) {
            self::Customer => 'customer.complaints.index',
            self::Admin, self::SuperAdmin => 'admin.complaints.index',
            self::FieldOfficer => 'officer.tasks.index',
        };
    }

    public function isAdminLike(): bool
    {
        return in_array($this, [self::Admin, self::SuperAdmin], true);
    }
}
