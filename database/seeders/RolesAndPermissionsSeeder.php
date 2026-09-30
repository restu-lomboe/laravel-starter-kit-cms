<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Create default permissions for each module and a Super Admin role
     * holding every permission.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $modules = ['permission', 'roles', 'users', 'companies'];

        $levelDetails = [
            'index' => ['read', 'Can view the list of :module'],
            'create' => ['create', 'Can create a new :singular'],
            'update' => ['update', 'Can update :module records'],
            'detail' => ['read', 'Can view :module details'],
            'delete' => ['delete', 'Can delete :module records'],
        ];

        foreach ($modules as $module) {
            foreach ($levelDetails as $level => [$value, $template]) {
                Permission::updateOrCreate(
                    ['name' => "{$module}.{$level}", 'guard_name' => 'web', 'company_id' => null],
                    [
                        'description' => str($template)->replace(':module', $module)->replace(':singular', str($module)->singular()),
                        'page' => $module,
                        'level' => $value,
                    ]
                );
            }
        }

        // Global authentication UI setting permission — only superadmin by default
        Permission::updateOrCreate(
            ['name' => 'setting.authentication-ui', 'guard_name' => 'web', 'company_id' => null],
            [
                'description' => 'Can manage global authentication UI settings',
                'page' => 'setting',
                'feature' => 'authentication-ui',
                'level' => 'update',
            ]
        );

        // Ensure Super Admin role is global (company_id null)
        $superAdmin = Role::updateOrCreate(
            ['name' => 'Super Admin', 'guard_name' => 'web', 'company_id' => null],
            []
        );
        $superAdmin->syncPermissions(Permission::whereNull('company_id')->get());

        // Duplicate global permissions for each existing company (so tenant sees own company's permissions)
        $globalPermissions = Permission::whereNull('company_id')->get();
        $companies = Company::all();

        foreach ($companies as $company) {
            foreach ($globalPermissions as $perm) {
                Permission::firstOrCreate(
                    ['name' => $perm->name, 'guard_name' => $perm->guard_name, 'company_id' => $company->id],
                    [
                        'description' => $perm->description,
                        'page' => $perm->page,
                        'feature' => $perm->feature,
                        'level' => $perm->level,
                    ]
                );
            }
        }
    }
}
