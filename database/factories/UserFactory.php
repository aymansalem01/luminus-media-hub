<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Give the user a role by code. Roles must already be seeded.
     */
    public function withRole(string $code): static
    {
        return $this->afterMaking(function (User $user) use ($code) {
            $user->role_id = Role::idFor($code);
        });
    }

    public function admin(): static
    {
        return $this->withRole(Role::ADMIN)->ofType(AccountType::Staff);
    }

    public function instructor(): static
    {
        return $this->withRole(Role::INSTRUCTOR)->ofType(AccountType::Staff);
    }

    public function ofType(AccountType $type): static
    {
        return $this->state(fn (array $attributes) => ['account_type' => $type->value]);
    }

    public function schoolStudent(): static
    {
        return $this->withRole(Role::STUDENT)->ofType(AccountType::SchoolStudent);
    }

    public function buyer(): static
    {
        return $this->ofType(AccountType::Buyer);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false, 'deactivated_at' => now()]);
    }

    public function student(): static
    {
        return $this->withRole(Role::STUDENT);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
