<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('Creating 40 Team Members...');
        User::factory()->count(40)->teamMember()->create();

        $this->command->info('Creating 40 Clients...');
        User::factory()->count(40)->client()->create();

        $this->command->info('Dummy data seeded successfully. Use `php artisan approvox:admin` if you need an admin.');
    }
}
