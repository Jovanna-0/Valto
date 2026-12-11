<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Enums\OrgRole;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;


class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function borrowRequests(): HasMany
    {
        return $this->hasMany(BorrowRequest::class, 'borrower_id');
    }

    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class, 'reported_by');
    }

    public function isAdminOf(Organization|int $organization): bool
    {
        $orgId = $organization instanceof Organization ? $organization->id : $organization;

        return $this->organizations()
            ->where('organizations.id', $orgId)
            ->wherePivot('role', OrgRole::Admin->value)
            ->exists();
    }

    public function isMemberOf(Organization|int $organization): bool
    {
        $orgId = $organization instanceof Organization ? $organization->id : $organization;

        return $this->organizations()
            ->where('organizations.id', $orgId)
            ->exists();
    }

    public function adminOrganizationIds(): Collection
    {
        return $this->organizations()
            ->wherePivot('role', OrgRole::Admin->value)
            ->pluck('organizations.id');
    }

}
