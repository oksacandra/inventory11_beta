<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $role = Role::findByName('admin', 'web');
        $customer = Role::findByName('customer', 'web');
        $role->givePermissionTo(Permission::where('guard_name', 'web')->get());
        $customer->givePermissionTo(Permission::where('guard_name', 'web')->whereIn('name', [
            'orders-access', 'orders-create', 'orders-update', 'orders-delete', 'orders-users',
            'transactions-access', 'transactions-users', 'dashboard-access', 'dashboard-users',
        ])->get());

        $password = env('INVENTORY_ADMIN_PASSWORD');
        if (!$password && !app()->environment('local', 'testing') && !User::where('email', 'admin@dev.com')->exists()) {
            throw new \RuntimeException('Set INVENTORY_ADMIN_PASSWORD before seeding an admin outside local/testing.');
        }
        $user = User::firstOrCreate(['email' => 'admin@dev.com'], [
            'name' => 'Administrator',
            'password' => Hash::make($password ?: 'password'),
        ]);
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
