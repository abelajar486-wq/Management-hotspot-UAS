<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'hotspot.view',
            'hotspot.accounts.create',
            'hotspot.accounts.update',
            'hotspot.accounts.delete',
            'hotspot.sessions.kick',
            'hotspot.access.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $administrator = Role::findOrCreate('administrator', 'web');
        $administrator->syncPermissions($permissions);

        $operator = Role::findOrCreate('operator', 'web');
        $operator->syncPermissions([
            'hotspot.view',
            'hotspot.accounts.create',
            'hotspot.accounts.update',
            'hotspot.sessions.kick',
        ]);

        $auditor = Role::findOrCreate('auditor', 'web');
        $auditor->syncPermissions([
            'hotspot.view',
        ]);
    }
}
