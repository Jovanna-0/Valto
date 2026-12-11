<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    //Connects an organization to its members (users), 
    // equipment (items), and requests it submitted (borrowRequests).

    // which column are safe to mass-assign
    protected $fillable = ['name', 'slug', 'description'];

        public function users(): BelongsToMany
        {
            return $this->belongsToMany(User::class)
                ->withPivot('role')
                ->withTimestamps();
        }

        public function items(): HasMany
        {
            return $this->hasMany(Item::class);
        }

        public function borrowRequests(): HasMany
        {
            return $this->hasMany(BorrowRequest::class, 'borrower_organization_id');
        }

}
