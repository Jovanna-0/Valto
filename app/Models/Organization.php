<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Campus organization such as HIMTI, KMBD, or TFISC.
class Organization extends Model
{
    // Columns that can be filled via create() or update().
    protected $fillable = ['name', 'slug', 'description'];

    // Members and admins who belong to this organization (includes their role on the pivot).
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    // Equipment owned by this organization.
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    // Borrow requests submitted on behalf of this organization.
    public function borrowRequests(): HasMany
    {
        return $this->hasMany(BorrowRequest::class, 'borrower_organization_id');
    }
}
