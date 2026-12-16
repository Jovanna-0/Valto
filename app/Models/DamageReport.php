<?php

namespace App\Models;

use App\Enums\DamageReportStatus;
use App\Enums\DamageSeverity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

// Record of reported damage on an item, including optional photo evidence and repair notes.
class DamageReport extends Model
{
    // Columns that can be filled via create() or update().
    protected $fillable = [
        'item_id',
        'borrow_request_id',
        'reported_by',
        'severity',
        'description',
        'photo_path',
        'status',
        'resolution_notes',
        'resolved_by',
        'resolved_at',
    ];

    // Cast severity and status to enums and resolved_at to a Carbon datetime.
    protected function casts(): array
    {
        return [
            'severity' => DamageSeverity::class,
            'status' => DamageReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    // The damaged item.
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    // Optional borrow request where the damage happened.
    public function borrowRequest(): BelongsTo
    {
        return $this->belongsTo(BorrowRequest::class);
    }

    // User who filed the damage report.
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    // Owning org admin who marked the report resolved.
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // Build the public Supabase Storage URL for the damage photo, or null if none was uploaded.
    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('s3')->url($this->photo_path) : null;
    }
}
