<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

// student organization model
class Organization extends Model
{
    // fillable columns
    protected $fillable = ['name', 'slug', 'description'];

    // org members and admins (with role)
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    // items owned by this org
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    // requests made for this org
    public function borrowRequests(): HasMany
    {
        return $this->hasMany(BorrowRequest::class, 'borrower_organization_id');
    }
}
