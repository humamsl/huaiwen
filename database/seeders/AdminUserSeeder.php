<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates the initial super administrator from ADMIN_* environment variables.
 * No password is hardcoded: if ADMIN_PASSWORD is empty a random one is generated
 * and printed once to the console.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower((string) env('ADMIN_EMAIL', 'admin@huaiwen.test'));

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Administrator {$email} already exists – skipped.");

            return;
        }

        $password = (string) env('ADMIN_PASSWORD', '');
        $generated = $password === '';
        if ($generated) {
            $password = Str::password(16, symbols: false);
        }

        User::create([
            'name' => env('ADMIN_NAME', 'Administrator'),
            'email' => $email,
            'password' => $password,
            'role_id' => Role::where('slug', Role::SUPER_ADMIN)->value('id'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->command?->info("Super administrator created: {$email}");
        if ($generated) {
            $this->command?->warn("Generated password (shown once, change it after login): {$password}");
        }
    }
}
