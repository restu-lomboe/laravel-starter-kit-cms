<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    /**
     * Users belonging to this company (primary one-to-many via users.company_id).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Legacy many-to-many pivot.
     */
    public function pivotUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_users')
            ->withTimestamps();
    }

    /**
     * Tenant admins: users in this company that hold any role (or just first created).
     */
    public function admins(): HasMany
    {
        return $this->hasMany(User::class)->orderBy('created_at');
    }

    public function primaryAdmin(): ?User
    {
        return $this->admins()->first();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
