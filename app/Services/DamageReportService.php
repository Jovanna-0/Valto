<?php

namespace App\Services;

use App\Enums\BorrowStatus;
use App\Enums\DamageReportStatus;
use App\Enums\DamageSeverity;
use App\Enums\ItemStatus;
use App\Models\BorrowRequest;
use App\Models\DamageReport;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

// handles damage reports, photos, and item status updates
class DamageReportService
{
    // save report, upload photo, and block item if moderate/severe
    public function createReport(User $reporter, array $data, ?UploadedFile $photo = null): DamageReport
    {
        $itemId = (int) $data['item_id'];
        $borrowRequestId = isset($data['borrow_request_id']) && $data['borrow_request_id'] !== ''
            ? (int) $data['borrow_request_id']
            : null;

        // linked borrow record must match the item
        if ($borrowRequestId !== null) {
            $belongsToItem = BorrowRequest::whereKey($borrowRequestId)
                ->where('item_id', $itemId)
                ->exists();

            if (! $belongsToItem) {
                throw ValidationException::withMessages([
                    'borrow_request_id' => 'The selected borrow record does not match the selected item.',
                ]);
            }
        }

        // convert string to enum
        $severity = $data['severity'] instanceof DamageSeverity
            ? $data['severity']
            : DamageSeverity::from($data['severity']);

        // upload photo to s3 if given
        $photoPath = $photo ? Storage::disk('s3')->putFile('damage-reports', $photo) : null;

        try {
            return DB::transaction(function () use ($reporter, $itemId, $borrowRequestId, $severity, $data, $photoPath): DamageReport {
                // lock item row before updating status
                $item = Item::whereKey($itemId)->lockForUpdate()->firstOrFail();

                $report = DamageReport::create([
                    'item_id' => $item->id,
                    'borrow_request_id' => $borrowRequestId,
                    'reported_by' => $reporter->id,
                    'severity' => $severity,
                    'description' => $data['description'],
                    'photo_path' => $photoPath,
                    'status' => DamageReportStatus::Open,
                ]);

                // block item on moderate/severe; do not downgrade damaged
                if ($severity === DamageSeverity::Severe) {
                    $item->update(['status' => ItemStatus::Damaged]);
                } elseif ($severity === DamageSeverity::Moderate && $item->status !== ItemStatus::Damaged) {
                    $item->update(['status' => ItemStatus::Maintenance]);
                }

                return $report;
            });
        } catch (Throwable $e) {
            // delete uploaded photo if db save failed
            if ($photoPath) {
                Storage::disk('s3')->delete($photoPath);
            }

            throw $e;
        }
    }

    // resolve report and restore item if no other blocking reports stay open
    public function resolveReport(DamageReport $damageReport, User $admin, ?string $resolutionNotes = null): DamageReport
    {
        return DB::transaction(function () use ($damageReport, $admin, $resolutionNotes): DamageReport {
            $item = Item::whereKey($damageReport->item_id)->lockForUpdate()->firstOrFail();
            $damageReport->refresh();

            // skip if already resolved
            if ($damageReport->status !== DamageReportStatus::Open) {
                throw ValidationException::withMessages([
                    'status' => 'This damage report is already resolved.',
                ]);
            }

            // save resolver and notes
            $damageReport->update([
                'status' => DamageReportStatus::Resolved,
                'resolution_notes' => $resolutionNotes,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            // check remaining open blocking reports
            $remainingBlockingSeverities = $item->damageReports()
                ->where('status', DamageReportStatus::Open)
                ->whereIn('severity', [DamageSeverity::Moderate, DamageSeverity::Severe])
                ->pluck('severity');

            // set status from worst remaining issue or active loan
            if ($remainingBlockingSeverities->contains(DamageSeverity::Severe)) {
                $item->update(['status' => ItemStatus::Damaged]);
            } elseif ($remainingBlockingSeverities->contains(DamageSeverity::Moderate)) {
                $item->update(['status' => ItemStatus::Maintenance]);
            } elseif ($item->borrowRequests()->where('status', BorrowStatus::Borrowed)->exists()) {
                $item->update(['status' => ItemStatus::Borrowed]);
            } else {
                $item->update(['status' => ItemStatus::Available]);
            }

            return $damageReport;
        });
    }
}
