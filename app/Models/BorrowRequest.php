<?php

namespace App\Models;

use App\Enums\BorrowStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Booking record tracking who wants to borrow an item, when, and its current status.
class BorrowRequest extends Model
{
    // Columns that can be filled via create() or update().
    protected $fillable = [
        'item_id',
        'borrower_id',
        'borrower_organization_id',
        'start_date',
        'end_date',
        'purpose',
        'status',
        'approved_by',
        'rejection_reason',
        'picked_up_at',
        'returned_at',
    ];

    // Cast date/time fields to Carbon objects and status to the BorrowStatus enum.
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => BorrowStatus::class,
            'picked_up_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    // The item being requested.
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    // The user who submitted the borrow request.
    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    // The organization the borrower is requesting on behalf of.
    public function borrowerOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'borrower_organization_id');
    }

    // The owning org admin who approved or rejected the request.
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Damage reports linked to this borrowing session.
    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }

    // True when the item is still out on loan past its return date (checked on page load, no cron needed).
    public function isOverdue(): bool
    {
        return $this->status === BorrowStatus::Borrowed
            && now()->startOfDay()->gt($this->end_date);
    }
}
