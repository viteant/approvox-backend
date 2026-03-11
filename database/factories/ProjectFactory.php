<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => \App\Models\User::factory(),
            'title' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'status' => $this->faker->randomElement(\App\Enums\ProjectStatus::cases()),
            'is_in_quotation' => $this->faker->boolean(),
            'agreed_price' => $this->faker->randomFloat(2, 500, 10000),
            'payment_term' => $this->faker->randomElement(\App\Enums\PaymentTerm::cases()),
            'estimated_delivery_date' => $this->faker->dateTimeBetween('+1 month', '+6 months'),
            'actual_delivery_date' => null,
            'total_hours_invested' => $this->faker->numberBetween(0, 100),
        ];
    }
}
