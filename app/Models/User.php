<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\OrgRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

// user account model
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // fillable columns
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // hide sensitive fields
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // hash password and cast timestamps
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // orgs this user belongs to (with role)
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    // user's borrow requests
    public function borrowRequests(): HasMany
    {
        return $this->hasMany(BorrowRequest::class, 'borrower_id');
    }

    // user's damage reports
    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class, 'reported_by');
    }

    // cache admin org ids for this request
    private ?Collection $cachedAdminOrgIds = null;

    // check if admin of org
    public function isAdminOf(Organization|int $organization): bool
    {
        $orgId = $organization instanceof Organization ? $organization->id : $organization;

        return $this->adminOrganizationIds()->contains($orgId);
    }

    // check if member of org
    public function isMemberOf(Organization|int $organization): bool
    {
        $orgId = $organization instanceof Organization ? $organization->id : $organization;

        return $this->organizations()
            ->where('organizations.id', $orgId)
            ->exists();
    }

    // org ids where user is admin (queried once)
    public function adminOrganizationIds(): Collection
    {
        if ($this->cachedAdminOrgIds === null) {
            $this->cachedAdminOrgIds = $this->organizations()
                ->wherePivot('role', OrgRole::Admin->value)
                ->pluck('organizations.id');
        }

        return $this->cachedAdminOrgIds;
    }
}
