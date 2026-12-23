<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'manage-users',
            'verify-licenses',
            'verify-institutions',
            'moderate-jobs',
            'moderate-blog',
            'manage-complaints',
            'manage-roles',
            'view-audit-logs',
            'generate-reports',
            'post-jobs',
            'search-professionals',
            'manage-applications',
            'apply-jobs',
            'manage-profile',
            'author-blog',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate('admin', 'web');
        $admin->syncPermissions($permissions);

        $employer = Role::findOrCreate('employer', 'web');
        $employer->syncPermissions([
            'post-jobs',
            'search-professionals',
            'manage-applications',
        ]);

        $professional = Role::findOrCreate('professional', 'web');
        $professional->syncPermissions([
            'apply-jobs',
            'manage-profile',
            'author-blog',
        ]);
    }
}
