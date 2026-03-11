<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Adjustment>
 */
class AdjustmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => \App\Models\Project::factory(),
            'reported_by_client_id' => \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::CLIENT]),
            'title' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'status' => \App\Enums\AdjustmentStatus::PENDING,
            'type' => \App\Enums\AdjustmentType::CORRECTION,
        ];
    }
}
