<?php

namespace App\Enums;

// Tracks whether a damage report is still open or has been fixed.
enum DamageReportStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}
