<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

// campus equipment item model
class Item extends Model
{
    // fillable columns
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

    // cast status to enum
    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
        ];
    }

    // owning organization
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    // item's borrow requests
    public function borrowRequests(): HasMany
    {
        return $this->hasMany(BorrowRequest::class);
    }

    // item's damage reports
    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }

    // public s3 url for item photo
    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('s3')->url($this->photo_path) : null;
    }

    // false if maintenance or damaged
    public function isBookable(): bool
    {
        return ! in_array($this->status, [ItemStatus::Maintenance, ItemStatus::Damaged], true);
    }
}
