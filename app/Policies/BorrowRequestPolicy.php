<?php

namespace App\Policies;

use App\Enums\BorrowStatus;
use App\Models\BorrowRequest;
use App\Models\User;

// Access control rules for borrowing requests and approval actions.
class BorrowRequestPolicy
{
    // Any member of a campus organization can request to borrow items.
    public function create(User $user): bool
    {
        return $user->organizations()->exists();
    }

    // Only the original borrower can cancel their own request, and only while it is still pending.
    public function cancel(User $user, BorrowRequest $borrowRequest): bool
    {
        return $borrowRequest->borrower_id === $user->id
            && $borrowRequest->status === BorrowStatus::Pending;
    }

    // Only the owning organization's admin can approve a request.
    public function approve(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // Only the owning organization's admin can reject a request.
    public function reject(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // Only the owning organization's admin can mark an approved item as picked up (Borrowed).
    public function markPickedUp(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // Only the owning organization's admin can confirm an item has been returned.
    public function confirmReturn(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // Helper: checks if the user is an admin of the organization that owns the requested item.
    private function isOwningOrgAdmin(User $user, BorrowRequest $borrowRequest): bool
    {
        return $user->isAdminOf($borrowRequest->item->organization_id);
    }
}
