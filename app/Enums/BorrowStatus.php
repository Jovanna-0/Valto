<?php

namespace App\Enums;

// Status stages for a borrow request (overdue is computed dynamically, not stored here).
enum BorrowStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Borrowed = 'borrowed';
    case Returned = 'returned';

    // Return a readable label for Blade badges.
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
            self::Borrowed => 'Borrowed',
            self::Returned => 'Returned',
        };
    }
}
