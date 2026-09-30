<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\PermissionRegistrar;

class Permission extends SpatiePermission
{
    protected $fillable = [
        'name',
        'guard_name',
        'description',
        'page',
        'feature',
        'level',
        'company_id',
    ];

    protected $casts = [
        'company_id' => 'integer',
    ];

    /**
     * Scope to enforce tenant isolation:
     * - superadmin (is_super_admin = true) sees only global permissions (company_id null)
     * - tenant sees only own company's permissions (company_id = auth company_id)
     */
    public function scopeForAuthUserCompany(Builder $query): Builder
    {
        if (! auth()->check()) {
            return $query;
        }

        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return $query->whereNull('company_id');
        }

        return $query->where('company_id', $user->company_id);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    protected static function getPermissions(array $params = [], bool $onlyOne = false): Collection
    {
        // Make permission lookup company-aware: superadmin looks for null, tenant looks for own company
        if (auth()->check() && ! array_key_exists('company_id', $params) && isset($params['name'])) {
            $user = auth()->user();
            if ($user->isSuperAdmin()) {
                $params['company_id'] = null;
            } elseif ($user->company_id) {
                $params['company_id'] = $user->company_id;
            }
        }

        return app(PermissionRegistrar::class)
            ->setPermissionClass(static::class)
            ->getPermissions($params, $onlyOne);
    }

    protected static function getPermission(array $params = []): ?\Spatie\Permission\Contracts\Permission
    {
        return static::getPermissions($params, true)->first();
    }
}
