<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        // Clear cached permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Explicitly use sanctum guard
        $guard = 'sanctum';

        // Define permissions
        $permissions = [
            // User Management
            'create users',
            'edit users',
            'delete users',
            'view users',
            // Student Management
            'view students',
            'create students',
            'edit students',
            'delete students',
            'assign counsellor',
            // Follow-up Management
            'view follow-ups',
            'create follow-ups',
            'edit follow-ups',
            'delete follow-ups',
            // System Management
            'manage system',
            'send emails',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => $guard,
            ]);
        }

        // Create roles and assign permissions
        $adminRole = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => $guard,
        ]);
        $adminRole->givePermissionTo(Permission::all());

        $counsellorRole = Role::firstOrCreate([
            'name' => 'counsellor',
            'guard_name' => $guard,
        ]);
        $counsellorRole->givePermissionTo([
          'view students',
            'create students',
            'edit students',
            'view follow-ups',
            'create follow-ups',
            'edit follow-ups',
            'send emails',
        ]);
    }
}
