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

// handles borrow rules and status updates
class BorrowRequestService
{
    // check if dates clash with an active or approved booking
    public function hasDateOverlap(Item $item, string $startDate, string $endDate, ?int $ignoreRequestId = null): bool
    {
        return $item->borrowRequests()
            ->whereIn('status', [BorrowStatus::Approved, BorrowStatus::Borrowed])
            ->when($ignoreRequestId !== null, fn ($q) => $q->where('id', '!=', $ignoreRequestId))
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->exists();
    }

    // validate rules and save a new pending request
    public function createRequest(User $borrower, Item $item, array $data): BorrowRequest
    {
        // item must be bookable
        if (! $item->isBookable()) {
            throw ValidationException::withMessages([
                'item' => 'This item is currently under maintenance or damaged and cannot be borrowed.',
            ]);
        }

        // user must belong to the chosen org
        if (! $borrower->isMemberOf((int) $data['borrower_organization_id'])) {
            throw ValidationException::withMessages([
                'borrower_organization_id' => 'You must be a member of the selected organization.',
            ]);
        }

        // block overlapping dates
        if ($this->hasDateOverlap($item, $data['start_date'], $data['end_date'])) {
            throw ValidationException::withMessages([
                'start_date' => 'These dates overlap with an existing approved or active booking for this item.',
            ]);
        }

        // save as pending for admin review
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

    // approve request inside a transaction to avoid double-booking
    public function approve(BorrowRequest $borrowRequest, User $admin): BorrowRequest
    {
        return DB::transaction(function () use ($borrowRequest, $admin): BorrowRequest {
            // lock item row during check
            $item = Item::whereKey($borrowRequest->item_id)->lockForUpdate()->firstOrFail();
            $borrowRequest->refresh();

            // must still be pending
            if ($borrowRequest->status !== BorrowStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending requests can be approved.',
                ]);
            }

            // re-check item status
            if (! $item->isBookable()) {
                throw ValidationException::withMessages([
                    'item' => 'Cannot approve because this item is currently under maintenance or damaged.',
                ]);
            }

            // re-check date clashes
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

            // item stays available until pickup
            $borrowRequest->update([
                'status' => BorrowStatus::Approved,
                'approved_by' => $admin->id,
                'rejection_reason' => null,
            ]);

            return $borrowRequest;
        });
    }

    // reject pending request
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

    // cancel own pending request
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

    // mark approved request as picked up
    public function markPickedUp(BorrowRequest $borrowRequest): BorrowRequest
    {
        return DB::transaction(function () use ($borrowRequest): BorrowRequest {
            // lock item row so it is not handed out twice
            $item = Item::whereKey($borrowRequest->item_id)->lockForUpdate()->firstOrFail();
            $borrowRequest->refresh();

            if ($borrowRequest->status !== BorrowStatus::Approved) {
                throw ValidationException::withMessages([
                    'status' => 'Only approved requests can be marked as picked up.',
                ]);
            }

            // item must be free and not damaged
            if (! $item->isBookable() || $item->status === ItemStatus::Borrowed) {
                throw ValidationException::withMessages([
                    'item' => 'This item is not currently available for handover.',
                ]);
            }

            // mark both request and item as borrowed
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

    // mark borrowed item returned and update item status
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

            // close request with return time
            $borrowRequest->update([
                'status' => BorrowStatus::Returned,
                'returned_at' => now(),
            ]);

            // check open moderate/severe damage before restoring status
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
