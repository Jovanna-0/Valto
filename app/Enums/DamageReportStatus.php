<?php

namespace App\Enums;

// Tracks whether a damage report is still waiting for repair (open) 
// or has been fixed and closed (resolved) by the owning org's admin.
enum DamageReportStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}
