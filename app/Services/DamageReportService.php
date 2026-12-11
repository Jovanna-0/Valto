<?php

namespace App\Services;

use App\Models\DamageReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Core business logic for damage reports & Supabase Storage uploads
 *
 * Key rules from spec:
 * - Upload photo evidence to Storage::disk('s3')->putFile('damage-reports', $photo) (max 3 MB for Vercel).
 * - Auto-Maintenance Flip: if severity->blocksBorrowing() is true (moderate -> maintenance, severe -> damaged),
 *   automatically update the item's status so nobody else can book it until resolved.
 * - On resolve: only flip item.status back to `available` if NO other open moderate/severe damage reports
 *   exist on that item and the item is not currently `borrowed`.
 */
class DamageReportService
{
    /**
     * Store a new damage report, optionally upload photo to Supabase Storage, and auto-update item status.
     */
    public function createReport(User $reporter, array $data, ?UploadedFile $photo = null): DamageReport
    {
        throw new RuntimeException('TODO (Person 2): implement DamageReportService::createReport');
    }

    /**
     * Mark an open damage report as Resolved and restore item status to Available when safe.
     */
    public function resolveReport(DamageReport $damageReport, User $admin, ?string $resolutionNotes = null): DamageReport
    {
        throw new RuntimeException('TODO (Person 2): implement DamageReportService::resolveReport');
    }
}
