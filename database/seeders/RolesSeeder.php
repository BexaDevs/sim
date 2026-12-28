<?php

namespace Database\Seeders;

use App\Support\Modules\ModuleRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Staff roles plus every permission modules declare. Safe to run repeatedly (post-deploy runs it). */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (app(ModuleRegistry::class)->permissions() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Permissions of the removed payment module.
        Permission::query()->where('name', 'like', 'billing.%')->get()->each->delete();

        Role::findOrCreate('super-admin', 'web');
        // A plain admin gets every view permission; manage permissions are granted per person by a super-admin.
        $admin = Role::findOrCreate('admin', 'web');
        $admin->syncPermissions(Permission::query()->where('name', 'like', '%.view')->pluck('name'));
    }
}
