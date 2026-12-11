<?php

namespace App\Services;

use App\Models\BorrowRequest;
use App\Models\Item;
use App\Models\User;
use RuntimeException;

/**
 * Core business logic for equipment borrowing 
 *
 * Key rules from spec:
 * - Date-Overlap Check: existing_start_date <= new_end_date AND existing_end_date >= new_start_date
 *   against existing `approved` or `borrowed` requests for the same item.
 * - Wrap approval inside DB::transaction() with lockForUpdate() on the item to prevent race conditions.
 * - Do NOT flip item.status to `borrowed` on approval; only flip on markPickedUp(),
 *   and flip back to `available` on confirmReturn() (unless open moderate/severe damage exists).
 */
class BorrowRequestService
{
    /**
     * Check if the requested date range clashes with any existing approved or borrowed request.
     */
    public function hasDateOverlap(Item $item, string $startDate, string $endDate, ?int $ignoreRequestId = null): bool
    {
        throw new RuntimeException('TODO (Person 2): implement BorrowRequestService::hasDateOverlap');
    }

    /**
     * Validate bookability & date overlap, then create a new Pending borrow request.
     */
    public function createRequest(User $borrower, Item $item, array $data): BorrowRequest
    {
        throw new RuntimeException('TODO (Person 2): implement BorrowRequestService::createRequest');
    }

    /**
     * Re-check date overlap inside a DB transaction and mark a Pending request as Approved.
     */
    public function approve(BorrowRequest $borrowRequest, User $admin): BorrowRequest
    {
        throw new RuntimeException('TODO (Person 2): implement BorrowRequestService::approve');
    }

    /**
     * Mark a Pending request as Rejected (with optional rejection_reason).
     */
    public function reject(BorrowRequest $borrowRequest, User $admin, ?string $reason = null): BorrowRequest
    {
        throw new RuntimeException('TODO (Person 2): implement BorrowRequestService::reject');
    }

    /**
     * Allow the borrower to cancel their own Pending request.
     */
    public function cancel(BorrowRequest $borrowRequest): BorrowRequest
    {
        throw new RuntimeException('TODO (Person 2): implement BorrowRequestService::cancel');
    }

    /**
     * Handover: mark an Approved request as Borrowed (set picked_up_at) and set item.status = Borrowed.
     */
    public function markPickedUp(BorrowRequest $borrowRequest): BorrowRequest
    {
        throw new RuntimeException('TODO (Person 2): implement BorrowRequestService::markPickedUp');
    }

    /**
     * Confirm return: mark Borrowed request as Returned (set returned_at) and set item.status = Available
     * if there are no open moderate/severe damage reports on the item.
     */
    public function confirmReturn(BorrowRequest $borrowRequest): BorrowRequest
    {
        throw new RuntimeException('TODO (Person 2): implement BorrowRequestService::confirmReturn');
    }
}
