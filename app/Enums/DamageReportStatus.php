<?php

namespace App\Enums;

// damage report status
enum DamageReportStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}
