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

// Authenticated user account; can belong to one or more campus organizations.
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    // Columns allowed during mass assignment.
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // Sensitive fields hidden from arrays and JSON output.
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Cast verification timestamp and automatically hash passwords.
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Organizations this user belongs to, along with their role (admin or member).
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    // Borrow requests created by this user.
    public function borrowRequests(): HasMany
    {
        return $this->hasMany(BorrowRequest::class, 'borrower_id');
    }

    // Damage reports submitted by this user.
    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class, 'reported_by');
    }

    // Cached admin organization IDs for the current request to avoid N+1 policy queries.
    private ?Collection $cachedAdminOrgIds = null;

    // Check if this user has the admin role in the given organization.
    public function isAdminOf(Organization|int $organization): bool
    {
        $orgId = $organization instanceof Organization ? $organization->id : $organization;

        return $this->adminOrganizationIds()->contains($orgId);
    }

    // Check if this user belongs to the given organization in any role.
    public function isMemberOf(Organization|int $organization): bool
    {
        $orgId = $organization instanceof Organization ? $organization->id : $organization;

        return $this->organizations()
            ->where('organizations.id', $orgId)
            ->exists();
    }

    // Return the IDs of all organizations where this user is an admin (queried once per request).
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
