<?php

namespace App\Enums;

// Current physical status of a campus item.
enum ItemStatus : string{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Maintenance = 'maintenance';
    case Damaged = 'damaged';

    // Return a readable label for Blade badges.
    public function label() : string{
        return match ($this) {
            self::Available => 'Available',
            self::Borrowed => 'Borrowed',
            self::Maintenance => 'Maintenance',
            self::Damaged => 'Damaged',
        };
    }
}
