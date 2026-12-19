<?php

namespace App\Models;

use App\Enums\DamageReportStatus;
use App\Enums\DamageSeverity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

// damage report model
class DamageReport extends Model
{
    // fillable columns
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

    // cast enums and resolved timestamp
    protected function casts(): array
    {
        return [
            'severity' => DamageSeverity::class,
            'status' => DamageReportStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    // damaged item
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    // optional linked borrow request
    public function borrowRequest(): BelongsTo
    {
        return $this->belongsTo(BorrowRequest::class);
    }

    // user who filed report
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    // admin who resolved report
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // public s3 url for damage photo
    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('s3')->url($this->photo_path) : null;
    }
}
