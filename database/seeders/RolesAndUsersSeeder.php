<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crée les permissions (via Shield), le rôle super_admin, le rôle « gestionnaire »
 * et les deux comptes. Identifiants lus dans .env (ADMIN_* et MANAGER_*).
 */
class RolesAndUsersSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--no-interaction' => true]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        // Rôle « gestionnaire » : stock + clients + facturation, sans suppression ni administration.
        // Ses permissions restent modifiables dans Administration › Rôles.
        $manager = Role::firstOrCreate(['name' => 'gestionnaire', 'guard_name' => 'web']);
        $allowed = Permission::query()->pluck('name')->filter(function (string $p) {
            [$action, $subject] = array_pad(explode(':', $p, 2), 2, '');

            if (in_array($subject, ['Role', 'User', 'Settings'], true)) {
                return false;
            }
            if (str_starts_with($action, 'Delete') || str_starts_with($action, 'ForceDelete') || str_starts_with($action, 'Restore')) {
                return false;
            }

            return true;
        });
        $manager->syncPermissions($allowed->values()->all());

        $admin = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@mashaallahbusinesssarlu.com')],
            ['name' => env('ADMIN_NAME', 'Super Admin'), 'password' => env('ADMIN_PASSWORD', 'ChangeMe!2026'), 'is_active' => true],
        );
        $admin->syncRoles([$superAdmin]);

        $user = User::updateOrCreate(
            ['email' => env('MANAGER_EMAIL', 'gestion@mashaallahbusinesssarlu.com')],
            ['name' => env('MANAGER_NAME', 'Gestionnaire'), 'password' => env('MANAGER_PASSWORD', 'ChangeMe!2026'), 'is_active' => true],
        );
        $user->syncRoles([$manager]);
    }
}
