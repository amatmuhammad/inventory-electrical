<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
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
            'dashboard.view',
            'warehouse.view',
            'warehouse.manage',
            'warehouse.delete',
            'warehouse.verify',
            'electrical.view',
            'electrical.manage',
            'borrow.create',
            'borrow.return',
            'borrow.view_all',
            'audit.view',
            'users.manage',
            'reports.export',
            'security.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $warehouseAll = [
            'dashboard.view', 'warehouse.view', 'warehouse.manage', 'warehouse.delete',
            'warehouse.verify', 'electrical.view', 'electrical.manage', 'borrow.create',
            'borrow.return', 'borrow.view_all', 'audit.view', 'reports.export', 'security.manage',
        ];

        $roles = [
            RoleEnum::SUPER_ADMIN->value => $permissions,
            RoleEnum::KADIV_ELEKTRIKAL->value => $warehouseAll,
            RoleEnum::KADIV_GUDANG->value => $warehouseAll,
            RoleEnum::STAF_GUDANG->value => [
                'dashboard.view', 'warehouse.view', 'warehouse.manage',
                'electrical.view', 'borrow.create', 'borrow.return', 'security.manage',
            ],
            RoleEnum::TEKNISI->value => [
                'dashboard.view', 'warehouse.view', 'electrical.view',
                'borrow.create', 'borrow.return', 'security.manage',
            ],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
