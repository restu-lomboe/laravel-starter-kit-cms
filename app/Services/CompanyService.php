<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CompanyService
{
    /**
     * Create company together with its initial admin user(s).
     *
     * @param  array<string, mixed>  $companyData  validated company attributes (name, slug, etc.)
     * @param  array<string, mixed>  $userData  validated admin user attributes (name, email, password)
     * @param  array<int>  $roleIds  role IDs to assign (multiple allowed)
     */
    public function createCompanyWithAdmin(array $companyData, array $userData, array $roleIds = []): array
    {
        return DB::transaction(function () use ($companyData, $userData, $roleIds) {
            $companyData['slug'] = $companyData['slug'] ?? Str::slug($companyData['name']);
            $company = Company::create($companyData);

            $user = User::create([
                'name' => $userData['name'],
                'email' => $userData['email'],
                'password' => Hash::make($userData['password']),
                'company_id' => $company->id,
                'is_super_admin' => false,
            ]);

            // Keep pivot in sync for backward-compat queries
            CompanyUser::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
            ]);

            if (! empty($roleIds)) {
                $globalRoles = Role::whereIn('id', $roleIds)->whereNull('company_id')->get();

                $duplicatedRoleIds = [];

                foreach ($globalRoles as $globalRole) {
                    // Duplicate role for this company (keep global, create copy)
                    $companyRole = Role::firstOrCreate(
                        ['name' => $globalRole->name, 'guard_name' => $globalRole->guard_name, 'company_id' => $company->id],
                        []
                    );

                    // Duplicate permissions attached to the global role, scoped to this company
                    $globalPermissions = $globalRole->permissions()->whereNull('company_id')->get();
                    $companyPermissionIds = [];

                    foreach ($globalPermissions as $perm) {
                        $companyPerm = Permission::firstOrCreate(
                            ['name' => $perm->name, 'guard_name' => $perm->guard_name, 'company_id' => $company->id],
                            [
                                'description' => $perm->description,
                                'page' => $perm->page,
                                'feature' => $perm->feature,
                                'level' => $perm->level,
                            ]
                        );
                        $companyPermissionIds[] = $companyPerm->id;
                    }

                    // Sync duplicated role's permissions to duplicated company permissions
                    if (! empty($companyPermissionIds)) {
                        $companyRole->syncPermissions($companyPermissionIds);
                    }

                    $duplicatedRoleIds[] = $companyRole->id;
                }

                if (! empty($duplicatedRoleIds)) {
                    $user->syncRoles($duplicatedRoleIds);
                }
            }

            return [$company, $user];
        });
    }

    /**
     * Update company attributes.
     */
    public function updateCompany(Company $company, array $data): Company
    {
        if (isset($data['name']) && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $company->update($data);

        return $company;
    }

    /**
     * Assign existing user to company (if needed for future many-to-one enforcement).
     */
    public function assignUserToCompany(User $user, Company $company): void
    {
        DB::transaction(function () use ($user, $company) {
            $user->update(['company_id' => $company->id]);
            CompanyUser::updateOrCreate(
                ['user_id' => $user->id, 'company_id' => $company->id]
            );
        });
    }
}
