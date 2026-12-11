<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

// Access control rules for campus inventory items.
class ItemPolicy
{
    // Any logged-in user can browse the campus catalog.
    public function viewAny(User $user): bool
    {
        return true;
    }

    // Any logged-in user can view an item's detail page.
    public function view(User $user, Item $item): bool
    {
        return true;
    }

    // Only users who are an admin of at least one organization can list new items.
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
