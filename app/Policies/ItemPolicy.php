<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

// item permissions
class ItemPolicy
{
    // anyone logged in can browse
    public function viewAny(User $user): bool
    {
        return true;
    }

    // anyone logged in can view an item
    public function view(User $user, Item $item): bool
    {
        return true;
    }

    // any org admin can add items
    public function create(User $user): bool
    {
        return $user->adminOrganizationIds()->isNotEmpty();
    }

    // owning org admin only
    public function update(User $user, Item $item): bool
    {
        return $user->isAdminOf($item->organization_id);
    }

    // owning org admin only
    public function delete(User $user, Item $item): bool
    {
        return $user->isAdminOf($item->organization_id);
    }
}
