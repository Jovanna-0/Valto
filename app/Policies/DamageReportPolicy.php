<?php

namespace App\Policies;

use App\Models\DamageReport;
use App\Models\User;

// Access control rules for reporting and resolving item damage.
class DamageReportPolicy
{
    // Any logged-in user can view the damage reports log.
    public function viewAny(User $user): bool
    {
        return true;
    }

    // Any member or admin of a campus organization can submit a damage report.
    public function create(User $user): bool
    {
        return $user->organizations()->exists();
    }

    // Only an admin of the item's owning organization can mark a damage report as resolved.
    public function resolve(User $user, DamageReport $damageReport): bool
    {
        return $user->isAdminOf($damageReport->item->organization_id);
    }
}
