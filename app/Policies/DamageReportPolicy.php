<?php

namespace App\Policies;

use App\Models\DamageReport;
use App\Models\User;

// Permission checks for viewing, submitting, and resolving damage reports.
class DamageReportPolicy
{
    // Any signed-in user can view the damage report list.
    public function viewAny(User $user): bool
    {
        return true;
    }

    // Any member or admin of an organization can submit a damage report.
    public function create(User $user): bool
    {
        return $user->organizations()->exists();
    }

    // Only an admin of the item's owning organization can mark a damage report resolved.
    public function resolve(User $user, DamageReport $damageReport): bool
    {
        return $user->isAdminOf($damageReport->item->organization_id);
    }
}
