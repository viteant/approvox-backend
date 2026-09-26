<?php

namespace Database\Factories;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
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
            'role' => UserRole::TEAM_MEMBER,
            'is_active' => true,
            'client_status' => \App\Enums\ClientStatus::ACTIVE,
        ];
    }

    /**
     * Indicate that the user is a team member.
     */
    public function teamMember(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::TEAM_MEMBER,
            'job_title' => fake()->jobTitle(),
            'hourly_rate' => fake()->randomFloat(2, 15, 100),
            'client_status' => \App\Enums\ClientStatus::ACTIVE,
        ]);
    }

    /**
     * Indicate that the user is a client.
     */
    public function client(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::CLIENT,
            'company_name' => fake()->company(),
            'tax_id' => fake()->numerify('TAX-#########'),
            'client_status' => \App\Enums\ClientStatus::ACTIVE,
            'job_title' => null,
            'hourly_rate' => null,
        ]);
    }
}
