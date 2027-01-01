<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the roles, permissions, and demo users used by the Back-Office panel.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'cis.view',
            'cis.manage',
            'cis.kyc',
            'cis.document.view',
            'lns.view',
            'lns.verify',
            'lns.analyze',
            'lns.approve',
            'lns.disburse',
            'lns.payment',
            'lns.reverse',
            'lns.restructure',
            'lns.write_off',
            'lns.manage',
            'gls.view',
            'gls.manage',
            'users.manage',
            'parameters.manage',
            'audit.view',
            'reports.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $roles = [
            'Admin' => [
                'cis.view', 'cis.manage', 'cis.document.view', 'lns.manage',
                'gls.view', 'gls.manage', 'users.manage', 'parameters.manage', 'audit.view', 'reports.view',
            ],
            'StafKredit' => ['cis.view', 'cis.kyc', 'cis.document.view', 'lns.view', 'lns.verify'],
            'AnalisKredit' => ['cis.view', 'cis.document.view', 'lns.view', 'lns.analyze'],
            'Komite' => ['cis.view', 'cis.document.view', 'lns.view', 'lns.approve', 'lns.reverse', 'lns.restructure', 'lns.write_off', 'gls.view', 'reports.view'],
            'Teller' => ['cis.view', 'lns.view', 'lns.disburse', 'lns.payment'],
        ];

        foreach ($roles as $name => $rolePermissions) {
            $role = Role::findOrCreate($name, 'web');
            $role->syncPermissions($rolePermissions);
        }

        $users = [
            'admin@bis.test' => ['Admin', 'Admin'],
            'staf@bis.test' => ['Staf Kredit', 'StafKredit'],
            'analis@bis.test' => ['Analis Kredit', 'AnalisKredit'],
            'komite@bis.test' => ['Komite', 'Komite'],
            'komite2@bis.test' => ['Komite 2', 'Komite'],
            'komite3@bis.test' => ['Komite 3', 'Komite'],
            'teller@bis.test' => ['Teller', 'Teller'],
            'teller2@bis.test' => ['Teller 2', 'Teller'],
        ];

        foreach ($users as $email => [$name, $role]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password'],
            );

            $user->syncRoles([$role]);
        }
    }
}
