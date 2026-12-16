<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

// Permission checks for campus catalog items.
class ItemPolicy
{
    // Any signed-in user can view the catalog list.
    public function viewAny(User $user): bool
    {
        return true;
    }

    // Any signed-in user can open an item detail page.
    public function view(User $user, Item $item): bool
    {
        return true;
    }

    // Only users who administer at least one organization can add new items.
    public function create(User $user): bool
    {
        return $user->adminOrganizationIds()->isNotEmpty();
    }

    // Only an admin of the organization that owns the item can edit it.
    public function update(User $user, Item $item): bool
    {
        return $user->isAdminOf($item->organization_id);
    }

    // Only an admin of the organization that owns the item can delete it.
    public function delete(User $user, Item $item): bool
    {
        return $user->isAdminOf($item->organization_id);
    }
}
