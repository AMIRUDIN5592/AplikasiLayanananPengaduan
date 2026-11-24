<?php

namespace App\Modules\Complaints\Presentation;

use App\Models\User;
use App\Modules\Complaints\Infrastructure\Complaint;
use App\Modules\Identity\Domain\Role;
use Illuminate\Auth\Access\Response;

final class ComplaintPolicy
{
    public function create(User $user): bool
    {
        return $user->is_active && $user->role === Role::Customer;
    }

    public function view(User $user, Complaint $complaint): Response
    {
        $allowed = $user->is_active && match ($user->role) {
            Role::Admin, Role::SuperAdmin => true,
            Role::Customer => $complaint->customer_id === $user->id,
            Role::FieldOfficer => $complaint->assignment?->officer_id === $user->id,
        };

        return $allowed ? Response::allow() : Response::denyAsNotFound();
    }

    public function manage(User $user, Complaint $complaint): bool
    {
        return $user->is_active && $user->role->isAdminLike();
    }

    public function handle(User $user, Complaint $complaint): Response
    {
        return $user->role === Role::FieldOfficer
            ? $this->view($user, $complaint)
            : Response::denyAsNotFound();
    }
}
