<?php

namespace App\Enums;

// damage severity levels
enum DamageSeverity: string
{
    case Minor = 'minor';
    case Moderate = 'moderate';
    case Severe = 'severe';

    // moderate and severe block borrowing
    public function blocksBorrowing(): bool
    {
        return in_array($this, [self::Moderate, self::Severe], true);
    }
}
