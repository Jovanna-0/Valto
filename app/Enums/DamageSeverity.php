<?php

namespace App\Enums;

// Classifies how serious a damage report is.
// blocksBorrowing() puts auto-maintenance business rule in one reusable helper 
// (moderate and severe return true, minor returns false)
enum DamageSeverity: string
{
    case Minor = 'minor';
    case Moderate = 'moderate';
    case Severe = 'severe';

    public function blocksBorrowing(): bool
    {
        return in_array($this, [self::Moderate, self::Severe], true);
    }
}
