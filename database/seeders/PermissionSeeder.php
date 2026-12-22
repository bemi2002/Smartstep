<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'view dashboard',
            'manage users',
            'manage roles',
            'view patients',
            'create patients',
            'edit patients',
            'delete patients',
            'manage appointments',
            'view devices',
            'create devices',
            'edit devices',
            'delete devices',
            'view gps',
            'view historical data',
            'view alerts',
            'view sms notifications',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $doctorRole = Role::firstOrCreate(['name' => 'doctor', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        $adminRole->syncPermissions(Permission::all());

        $doctorRole->syncPermissions([
            'view dashboard',
            'view patients', 'create patients', 'edit patients',
            'view devices',
            'view gps', 'view historical data',
            'view alerts', 'view sms notifications',
        ]);

        $userRole->syncPermissions([
            'view dashboard',
            'view patients',
            'view devices',
            'view gps',
            'view historical data',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}