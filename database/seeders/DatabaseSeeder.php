<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\DemoMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Root database seeder orchestrating master data, optional demo fixtures,
 * and optional environment-driven initial Administrator creation in production.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed master data and either demo fixtures or the initial production admin user.
     */
    public function run(): void
    {
        $this->call(MasterDataSeeder::class);

        if (DemoMode::isEnabled() || app()->environment(['local', 'testing'])) {
            $this->call(DemoDataSeeder::class);

            return;
        }

        if (User::query()->where('role', User::ROLE_ADMIN)->doesntExist()) {
            $email = config('medifin.admin_bootstrap.email');
            $password = config('medifin.admin_bootstrap.password');

            if (is_string($email) && trim($email) !== '' && is_string($password) && $password !== '') {
                Artisan::call('medifin:create-admin', [
                    '--username' => (string) config('medifin.admin_bootstrap.username', 'admin'),
                    '--email' => $email,
                    '--name' => (string) config('medifin.admin_bootstrap.name', 'Administrator medif.in'),
                    '--password' => $password,
                ]);
            } elseif ($this->command !== null) {
                $this->command->warn('No Administrator account exists yet. Run `php artisan medifin:create-admin` to provision one.');
            }
        }
    }
}
