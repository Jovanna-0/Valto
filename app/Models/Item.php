<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Item extends Model
{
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

    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function borrowRequests(): HasMany
    {
        return $this->hasMany(BorrowRequest::class);
    }

    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('s3')->url($this->photo_path) : null;
    }

    public function isBookable(): bool
    {
        return ! in_array($this->status, [ItemStatus::Maintenance, ItemStatus::Damaged], true);
    }
}
