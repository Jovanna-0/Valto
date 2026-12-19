<?php

namespace App\Enums;

// borrow request statuses (overdue is computed)
enum BorrowStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Borrowed = 'borrowed';
    case Returned = 'returned';

    // label for badges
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
