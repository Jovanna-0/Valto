<?php

namespace App\Policies;

use App\Enums\BorrowStatus;
use App\Models\BorrowRequest;
use App\Models\User;

// borrow request permissions
class BorrowRequestPolicy
{
    // must belong to an org
    public function create(User $user): bool
    {
        return $user->organizations()->exists();
    }

    // borrower only, while pending
    public function cancel(User $user, BorrowRequest $borrowRequest): bool
    {
        return $borrowRequest->borrower_id === $user->id
            && $borrowRequest->status === BorrowStatus::Pending;
    }

    // owning org admin only
    public function approve(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // owning org admin only
    public function reject(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // owning org admin only
    public function markPickedUp(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // owning org admin only
    public function confirmReturn(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // check if user admins the item's org
    private function isOwningOrgAdmin(User $user, BorrowRequest $borrowRequest): bool
    {
        return $user->isAdminOf($borrowRequest->item->organization_id);
    }
}
