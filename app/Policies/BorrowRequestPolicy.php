<?php

namespace App\Policies;

use App\Enums\BorrowStatus;
use App\Models\BorrowRequest;
use App\Models\User;

// Permission checks for submitting, cancelling, and managing borrow requests.
class BorrowRequestPolicy
{
    // Any user who belongs to an organization can submit a borrow request.
    public function create(User $user): bool
    {
        return $user->organizations()->exists();
    }

    // Only the person who made the request can cancel it, and only while it is still pending.
    public function cancel(User $user, BorrowRequest $borrowRequest): bool
    {
        return $borrowRequest->borrower_id === $user->id
            && $borrowRequest->status === BorrowStatus::Pending;
    }

    // Only the item owner's org admin can approve a request.
    public function approve(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // Only the item owner's org admin can reject a request.
    public function reject(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // Only the item owner's org admin can mark an approved item as picked up.
    public function markPickedUp(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // Only the item owner's org admin can confirm the item has been returned.
    public function confirmReturn(User $user, BorrowRequest $borrowRequest): bool
    {
        return $this->isOwningOrgAdmin($user, $borrowRequest);
    }

    // Check whether this user is an admin of the organization that owns the item.
    private function isOwningOrgAdmin(User $user, BorrowRequest $borrowRequest): bool
    {
        return $user->isAdminOf($borrowRequest->item->organization_id);
    }
}
