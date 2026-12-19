<?php

namespace App\Enums;

// item physical status
enum ItemStatus : string{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Maintenance = 'maintenance';
    case Damaged = 'damaged';

    // label for badges
    public function label() : string{
        return match ($this) {
            self::Available => 'Available',
            self::Borrowed => 'Borrowed',
            self::Maintenance => 'Maintenance',
            self::Damaged => 'Damaged',
        };
    }
}
