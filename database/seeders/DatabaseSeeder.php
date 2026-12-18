<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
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
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $doctorRole = Role::firstOrCreate([
            'name' => 'doctor',
            'guard_name' => 'web',
        ]);

        $userRole = Role::firstOrCreate([
            'name' => 'user',
            'guard_name' => 'web',
        ]);

        $patientPermissions = [
            'view patients',
            'create patients',
            'edit patients',
            'delete patients',
        ];

        $adminRole->syncPermissions(Permission::all());

        $doctorRole->givePermissionTo(['view patients', 'create patients', 'edit patients']);

        $userRole->revokePermissionTo($patientPermissions);

        $admin = User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
            ]
        );
        $admin->syncRoles(['admin']);

        $doctor = User::firstOrCreate(
            ['email' => 'doctor@gmail.com'],
            [
                'name' => 'Doctor User',
                'password' => Hash::make('password'),
            ]
        );
        $doctor->syncRoles(['doctor']);

        $user = User::firstOrCreate(
            ['email' => 'user@gmail.com'],
            [
                'name' => 'Regular User',
                'password' => Hash::make('password'),
            ]
        );
        $user->syncRoles(['user']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
