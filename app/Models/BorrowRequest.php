<?php

namespace App\Models;

use App\Enums\BorrowStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BorrowRequest extends Model
{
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

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function borrowerOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'borrower_organization_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === BorrowStatus::Borrowed
            && now()->startOfDay()->gt($this->end_date);
    }
}
