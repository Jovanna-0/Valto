<?php

namespace App\Enums;

// Severity levels for reported item damage.
enum DamageSeverity: string
{
    case Minor = 'minor';
    case Moderate = 'moderate';
    case Severe = 'severe';

    // Moderate and severe damage block the item from being borrowed until fixed.
    public function blocksBorrowing(): bool
    {
        return in_array($this, [self::Moderate, self::Severe], true);
    }
}
