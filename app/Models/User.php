<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

#[Fillable(['given_name', 'family_name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function getNameAttribute(): string
    {
        return trim($this->given_name.' '.$this->family_name);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)->withPivot('role')->withTimestamps();
    }

    public function applications(): BelongsToMany
    {
        return $this->belongsToMany(Application::class, 'application_assignments')
            ->withPivot('organization_id')
            ->withTimestamps();
    }

    public function isSuperAdministrator(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isOrganizationAdministrator(Organization|string $organization): bool
    {
        if ($this->isSuperAdministrator()) {
            return true;
        }

        $organizationId = $organization instanceof Organization ? $organization->getKey() : $organization;

        return $this->organizations()
            ->whereKey($organizationId)
            ->wherePivot('role', 'admin')
            ->where('organizations.is_active', true)
            ->exists();
    }
}
