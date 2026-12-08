<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Provisions or promotes an initial Administrator account securely without demo defaults.
 *
 * Essential when deploying with `APP_DEMO_MODE=false`, where DemoDataSeeder is skipped.
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'medifin:create-admin
        {--username= : Unique administrator username}
        {--email= : Unique administrator email}
        {--name=Administrator medif.in : Display name}
        {--password= : Password (min 12 chars in production, 8 locally)}';

    protected $description = 'Create an initial Administrator account for non-demo / production environments';

    /**
     * Execute the Artisan command to create a new Administrator user.
     */
    public function handle(AuditLogger $audit): int
    {
        $username = trim((string) ($this->option('username') ?: config('medifin.admin_bootstrap.username') ?: ''));
        if ($username === '') {
            $username = trim((string) $this->ask('Administrator username', 'admin'));
        }

        $email = Str::lower(trim((string) ($this->option('email') ?: config('medifin.admin_bootstrap.email') ?: '')));
        if ($email === '') {
            $email = Str::lower(trim((string) $this->ask('Administrator email')));
        }

        $name = trim((string) ($this->option('name') ?: config('medifin.admin_bootstrap.name') ?: 'Administrator medif.in'));

        $password = (string) ($this->option('password') ?: config('medifin.admin_bootstrap.password') ?: '');
        if ($password === '') {
            $password = (string) $this->secret('Administrator password');
        }

        if (preg_match('/^[a-zA-Z0-9._-]{3,64}$/', $username) !== 1) {
            $this->error('Username must be 3-64 characters (letters, digits, dot, underscore, hyphen).');

            return self::FAILURE;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('A valid administrator email address is required.');

            return self::FAILURE;
        }

        $minLength = app()->environment('production') ? 12 : 8;
        if (strlen($password) < $minLength) {
            $this->error("Password must be at least {$minLength} characters.");

            return self::FAILURE;
        }

        $duplicate = User::withTrashed()
            ->whereRaw('LOWER(username) = ?', [Str::lower($username)])
            ->orWhereRaw('LOWER(email) = ?', [$email])
            ->exists();

        if ($duplicate) {
            $this->error('A user with that username or email already exists.');

            return self::FAILURE;
        }

        do {
            $code = 'ADM-'.strtoupper(Str::random(6));
        } while (User::withTrashed()->where('user_code', $code)->exists());

        $admin = User::query()->create([
            'user_code' => $code,
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make($password),
            'role' => User::ROLE_ADMIN,
            'preferred_locale' => in_array((string) config('app.locale'), ['id', 'en'], true) ? (string) config('app.locale') : 'id',
            'is_active' => true,
        ]);

        $audit->record(
            action: 'cli_admin_created',
            actorUserId: $admin->id,
            entityType: 'user',
            entityId: $admin->id,
            newValues: ['username' => $admin->username, 'role' => User::ROLE_ADMIN],
        );

        $this->info("Administrator '{$admin->username}' ({$admin->user_code}) created successfully.");

        return self::SUCCESS;
    }
}
