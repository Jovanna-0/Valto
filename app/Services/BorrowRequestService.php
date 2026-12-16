<?php

namespace App\Services;

use App\Enums\BorrowStatus;
use App\Enums\DamageReportStatus;
use App\Enums\DamageSeverity;
use App\Enums\ItemStatus;
use App\Models\BorrowRequest;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Handles borrowing rules: date-overlap checks, approvals, handovers, and returns.
class BorrowRequestService
{
    // Check if the requested dates overlap any approved or borrowed booking on this item.
    public function hasDateOverlap(Item $item, string $startDate, string $endDate, ?int $ignoreRequestId = null): bool
    {
        return $item->borrowRequests()
            ->whereIn('status', [BorrowStatus::Approved, BorrowStatus::Borrowed])
            ->when($ignoreRequestId !== null, fn ($q) => $q->where('id', '!=', $ignoreRequestId))
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->exists();
    }

    // Check item availability, org membership, and date conflicts, then save a pending request.
    public function createRequest(User $borrower, Item $item, array $data): BorrowRequest
    {
        // Block requests if the item is damaged or in maintenance.
        if (! $item->isBookable()) {
            throw ValidationException::withMessages([
                'item' => 'This item is currently under maintenance or damaged and cannot be borrowed.',
            ]);
        }

        // Make sure the borrower belongs to the organization they picked.
        if (! $borrower->isMemberOf((int) $data['borrower_organization_id'])) {
            throw ValidationException::withMessages([
                'borrower_organization_id' => 'You must be a member of the selected organization.',
            ]);
        }

        // Block the booking if the dates clash with an existing booking.
        if ($this->hasDateOverlap($item, $data['start_date'], $data['end_date'])) {
            throw ValidationException::withMessages([
                'start_date' => 'These dates overlap with an existing approved or active booking for this item.',
            ]);
        }

        // Save the request as pending so the owning org admin can review it.
        return BorrowRequest::create([
            'item_id' => $item->id,
            'borrower_id' => $borrower->id,
            'borrower_organization_id' => $data['borrower_organization_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'purpose' => $data['purpose'],
            'status' => BorrowStatus::Pending,
        ]);
    }

    // Approve a pending request inside a transaction so overlapping requests cannot both pass.
    public function approve(BorrowRequest $borrowRequest, User $admin): BorrowRequest
    {
        return DB::transaction(function () use ($borrowRequest, $admin): BorrowRequest {
            // Lock the item row while checking dates and updating status.
            $item = Item::whereKey($borrowRequest->item_id)->lockForUpdate()->firstOrFail();
            $borrowRequest->refresh();

            // Only pending requests can be approved.
            if ($borrowRequest->status !== BorrowStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending requests can be approved.',
                ]);
            }

            // Re-check that the item has not been marked damaged or in maintenance since request time.
            if (! $item->isBookable()) {
                throw ValidationException::withMessages([
                    'item' => 'Cannot approve because this item is currently under maintenance or damaged.',
                ]);
            }

            // Re-check for date conflicts against bookings approved in the meantime.
            if ($this->hasDateOverlap(
                $item,
                $borrowRequest->start_date->toDateString(),
                $borrowRequest->end_date->toDateString(),
                $borrowRequest->id
            )) {
                throw ValidationException::withMessages([
                    'start_date' => 'Cannot approve: dates conflict with another approved or active booking.',
                ]);
            }

            // Mark the request approved; item status stays unchanged until pickup.
            $borrowRequest->update([
                'status' => BorrowStatus::Approved,
                'approved_by' => $admin->id,
                'rejection_reason' => null,
            ]);

            return $borrowRequest;
        });
    }

    // Reject a pending request and save an optional reason.
    public function reject(BorrowRequest $borrowRequest, User $admin, ?string $reason = null): BorrowRequest
    {
        if ($borrowRequest->status !== BorrowStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => 'Only pending requests can be rejected.',
            ]);
        }

        $borrowRequest->update([
            'status' => BorrowStatus::Rejected,
            'approved_by' => $admin->id,
            'rejection_reason' => $reason,
        ]);

        return $borrowRequest;
    }

    // Let the borrower cancel their own request while it is still pending.
    public function cancel(BorrowRequest $borrowRequest): BorrowRequest
    {
        if ($borrowRequest->status !== BorrowStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => 'Only pending requests can be cancelled.',
            ]);
        }

        $borrowRequest->update([
            'status' => BorrowStatus::Cancelled,
        ]);

        return $borrowRequest;
    }

    // Hand over an approved item and mark both the request and item as borrowed.
    public function markPickedUp(BorrowRequest $borrowRequest): BorrowRequest
    {
        return DB::transaction(function () use ($borrowRequest): BorrowRequest {
            // Lock the item row to avoid handing the same item out twice.
            $item = Item::whereKey($borrowRequest->item_id)->lockForUpdate()->firstOrFail();
            $borrowRequest->refresh();

            if ($borrowRequest->status !== BorrowStatus::Approved) {
                throw ValidationException::withMessages([
                    'status' => 'Only approved requests can be marked as picked up.',
                ]);
            }

            // Make sure the item is physically free and not damaged.
            if (! $item->isBookable() || $item->status === ItemStatus::Borrowed) {
                throw ValidationException::withMessages([
                    'item' => 'This item is not currently available for handover.',
                ]);
            }

            // Record pickup time and switch the item status to borrowed.
            $borrowRequest->update([
                'status' => BorrowStatus::Borrowed,
                'picked_up_at' => now(),
            ]);

            $item->update([
                'status' => ItemStatus::Borrowed,
            ]);

            return $borrowRequest;
        });
    }

    // Close a borrowed request as returned and restore the item status if it has no open blocking damage.
    public function confirmReturn(BorrowRequest $borrowRequest): BorrowRequest
    {
        return DB::transaction(function () use ($borrowRequest): BorrowRequest {
            $item = Item::whereKey($borrowRequest->item_id)->lockForUpdate()->firstOrFail();
            $borrowRequest->refresh();

            if ($borrowRequest->status !== BorrowStatus::Borrowed) {
                throw ValidationException::withMessages([
                    'status' => 'Only currently borrowed requests can be marked as returned.',
                ]);
            }

            // Mark the borrow request returned with the current timestamp.
            $borrowRequest->update([
                'status' => BorrowStatus::Returned,
                'returned_at' => now(),
            ]);

            // Check for any open moderate or severe damage reports before making the item available again.
            $openBlockingReports = $item->damageReports()
                ->where('status', DamageReportStatus::Open)
                ->whereIn('severity', [DamageSeverity::Moderate, DamageSeverity::Severe])
                ->pluck('severity');

            if ($openBlockingReports->contains(DamageSeverity::Severe)) {
                $item->update(['status' => ItemStatus::Damaged]);
            } elseif ($openBlockingReports->contains(DamageSeverity::Moderate)) {
                $item->update(['status' => ItemStatus::Maintenance]);
            } else {
                $item->update(['status' => ItemStatus::Available]);
            }

            return $borrowRequest;
        });
    }
}
