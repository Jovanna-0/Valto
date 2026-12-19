<?php

namespace App\Policies;

use App\Models\DamageReport;
use App\Models\User;

// damage report permissions
class DamageReportPolicy
{
    // anyone logged in can view reports
    public function viewAny(User $user): bool
    {
        return true;
    }

    // any org member can file a report
    public function create(User $user): bool
    {
        return $user->organizations()->exists();
    }

    // owning org admin only
    public function resolve(User $user, DamageReport $damageReport): bool
    {
        return $user->isAdminOf($damageReport->item->organization_id);
    }
}
