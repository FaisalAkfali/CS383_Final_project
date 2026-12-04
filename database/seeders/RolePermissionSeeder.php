<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $permissions = [
                'manage users', 'manage decks', 'play games',
                'view dashboards', 'assign decks', 'view all sessions',
            ];

            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
            }

            $adminRole = Role::findOrCreate('admin', 'web');
            $playerRole = Role::findOrCreate('player', 'web');
            $adminRole->syncPermissions($permissions);
            $playerRole->syncPermissions(['play games', 'view dashboards']);

            $instructorRole = Role::where('name', 'instructor')->where('guard_name', 'web')->first();
            if ($instructorRole) {
                User::role($instructorRole)->lazyById()->each(function (User $user) use ($instructorRole, $playerRole) {
                    $user->assignRole($playerRole);
                    $user->removeRole($instructorRole);
                });
                $instructorRole->delete();
            }

            foreach ([
                ['name' => 'Admin User', 'email' => 'admin@mindplay.com', 'role' => $adminRole],
                ['name' => 'Player User', 'email' => 'player@mindplay.com', 'role' => $playerRole],
            ] as $account) {
                $user = User::firstOrCreate(
                    ['email' => $account['email']],
                    ['name' => $account['name'], 'password' => Hash::make('password')]
                );
                if ($user->wasRecentlyCreated) {
                    $user->assignRole($account['role']);
                }
            }
        });
    }
}
