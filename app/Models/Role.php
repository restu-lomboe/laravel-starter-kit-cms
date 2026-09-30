<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

class Role extends SpatieRole
{
    protected $fillable = [
        'name',
        'guard_name',
        'company_id',
    ];

    protected $casts = [
        'company_id' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Scope to enforce tenant isolation:
     * - superadmin sees only global roles (company_id null)
     * - tenant sees only own company's roles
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

    protected static function findByParam(array $params = []): ?\Spatie\Permission\Contracts\Role
    {
        // Make role lookup company-aware when searching by name/guard
        if (auth()->check() && ! array_key_exists('company_id', $params) && isset($params['name'])) {
            $user = auth()->user();
            if ($user->isSuperAdmin()) {
                $params['company_id'] = null;
            } elseif ($user->company_id) {
                $params['company_id'] = $user->company_id;
            }
        }

        $query = static::query();

        $registrar = app(PermissionRegistrar::class);

        if ($registrar->teams) {
            $teamsKey = $registrar->teamsKey;
            $query->where(fn ($q) => $q->whereNull($teamsKey)
                ->orWhere($teamsKey, $params[$teamsKey] ?? getPermissionsTeamId())
            );
            unset($params[$teamsKey]);
        }

        foreach ($params as $key => $value) {
            if ($value === null) {
                $query->whereNull($key);
            } else {
                $query->where($key, $value);
            }
        }

        return $query->first();
    }
}
