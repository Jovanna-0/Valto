<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

// Single reusable equipment item or set listed in the shared catalog.
class Item extends Model
{
    // Columns that can be filled via create() or update().
    protected $fillable = [
        'organization_id',
        'name',
        'category',
        'description',
        'location',
        'condition_notes',
        'photo_path',
        'status',
    ];

    // Convert the status string in PostgreSQL to the ItemStatus enum automatically.
    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
        ];
    }

    // Organization that owns this item.
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    // All borrow requests ever made for this item.
    public function borrowRequests(): HasMany
    {
        return $this->hasMany(BorrowRequest::class);
    }

    // All damage reports filed for this item.
    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }

    // Build the public Supabase Storage URL for the item's photo, or null if none exists.
    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('s3')->url($this->photo_path) : null;
    }

    // Items in maintenance or damaged state cannot be booked until repaired.
    public function isBookable(): bool
    {
        return ! in_array($this->status, [ItemStatus::Maintenance, ItemStatus::Damaged], true);
    }
}
