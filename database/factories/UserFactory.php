<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123'),
            'remember_token' => Str::random(10),
            'is_active' => true,
        ];
    }

    public function superAdmin(): static
    {
        return $this->withRole(Role::SUPER_ADMIN, 'Super Administrator', array_keys(config('permissions')), true);
    }

    /** Assign (creating if needed) a role with the given permissions. */
    public function withRole(string $slug, string $name, array $permissions, bool $system = false): static
    {
        return $this->state(fn () => [
            'role_id' => Role::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'permissions' => $permissions, 'is_system' => $system,
            ])->id,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => ['email_verified_at' => null]);
    }
}
