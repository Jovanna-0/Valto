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

// Handles creating and resolving damage reports, photo uploads, and item status changes.
class DamageReportService
{
    // Save a damage report, upload any photo to Supabase Storage, and block the item if damage is moderate or severe.
    public function createReport(User $reporter, array $data, ?UploadedFile $photo = null): DamageReport
    {
        $itemId = (int) $data['item_id'];
        $borrowRequestId = isset($data['borrow_request_id']) && $data['borrow_request_id'] !== ''
            ? (int) $data['borrow_request_id']
            : null;

        // If a borrow record was selected, verify it belongs to the same item.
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

        // Convert string severity into the DamageSeverity enum.
        $severity = $data['severity'] instanceof DamageSeverity
            ? $data['severity']
            : DamageSeverity::from($data['severity']);

        // Upload damage photo to Supabase Storage if attached.
        $photoPath = $photo ? Storage::disk('s3')->putFile('damage-reports', $photo) : null;

        try {
            return DB::transaction(function () use ($reporter, $itemId, $borrowRequestId, $severity, $data, $photoPath): DamageReport {
                // Lock the item row before saving the report and changing its status.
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

                // Block borrowing on moderate or severe damage; never downgrade damaged to maintenance.
                if ($severity === DamageSeverity::Severe) {
                    $item->update(['status' => ItemStatus::Damaged]);
                } elseif ($severity === DamageSeverity::Moderate && $item->status !== ItemStatus::Damaged) {
                    $item->update(['status' => ItemStatus::Maintenance]);
                }

                return $report;
            });
        } catch (Throwable $e) {
            // Remove the uploaded photo if the database transaction failed.
            if ($photoPath) {
                Storage::disk('s3')->delete($photoPath);
            }

            throw $e;
        }
    }

    // Mark an open report resolved and restore item status only when no other blocking reports remain.
    public function resolveReport(DamageReport $damageReport, User $admin, ?string $resolutionNotes = null): DamageReport
    {
        return DB::transaction(function () use ($damageReport, $admin, $resolutionNotes): DamageReport {
            $item = Item::whereKey($damageReport->item_id)->lockForUpdate()->firstOrFail();
            $damageReport->refresh();

            // Stop if this report was already closed.
            if ($damageReport->status !== DamageReportStatus::Open) {
                throw ValidationException::withMessages([
                    'status' => 'This damage report is already resolved.',
                ]);
            }

            // Save who resolved the report, when it was fixed, and any repair notes.
            $damageReport->update([
                'status' => DamageReportStatus::Resolved,
                'resolution_notes' => $resolutionNotes,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            // Check if any other open moderate or severe reports still exist for this item.
            $remainingBlockingSeverities = $item->damageReports()
                ->where('status', DamageReportStatus::Open)
                ->whereIn('severity', [DamageSeverity::Moderate, DamageSeverity::Severe])
                ->pluck('severity');

            // Update item status based on the worst remaining issue or active loan.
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
