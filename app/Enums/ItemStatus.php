<?php

namespace App\Enums;

enum ItemStatus : string{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Maintenance = 'maintenance';
    case Damaged = 'damaged';

    public function label() : string{
        return match ($this) {
            self::Available => 'Available',
            self::Borrowed => 'Borrowed',
            self::Maintenance => 'Maintenance',
            self::Damaged => 'Damaged',
        };
    }
}

// Tracks an item's current physical state in the items table.

// label() returns clean display text ('Available', 'Maintenance', etc.) 
// so Person 3 can render status badges in Blade cleanly ({{ $item->status->label() }}).