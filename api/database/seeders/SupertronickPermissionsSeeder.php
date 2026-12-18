<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SupertronickPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'manage_currency',
            'list_landing',
            'register_landing',
            'edit_landing',
            'delete_landing',
            'manage_tv',
            'manage_warranties',
            'manage_service_orders',
            'manage_quotes',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate([
                'guard_name' => 'api',
                'name' => $name,
            ]);
        }
    }
}
