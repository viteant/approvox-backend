<?php

use App\Models\User;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\TimeLog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates total project cost correctly based on team member rates', function () {
    $project = Project::factory()->create(['agreed_price' => 5000]);
    
    $dev1 = User::factory()->create([
        'role' => UserRole::TEAM_MEMBER,
        'hourly_rate' => 50,
    ]);
    
    $dev2 = User::factory()->create([
        'role' => UserRole::TEAM_MEMBER,
        'hourly_rate' => 100,
    ]);

    TimeLog::factory()->create([
        'project_id' => $project->id,
        'user_id' => $dev1->id,
        'hours_spent' => 10, // 500
        'date' => now()->toDateString(),
    ]);

    TimeLog::factory()->create([
        'project_id' => $project->id,
        'user_id' => $dev2->id,
        'hours_spent' => 5, // 500
        'date' => now()->toDateString(),
    ]);

    expect((float) $project->total_cost)->toBe(1000.0);
});

it('prevents a client from logging time', function () {
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $project = Project::factory()->create(['client_id' => $client->id]);

    $response = $this->actingAs($client, 'sanctum')
        ->postJson("/api/projects/{$project->id}/time-logs", [
            'hours_spent' => 2,
            'date' => now()->toDateString(),
            'description' => 'Trying to log time',
        ]);

    $response->assertStatus(403);
});

it('returns accurate profit margins in the summary', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $project = Project::factory()->create(['agreed_price' => 1000]);
    
    $dev = User::factory()->create([
        'role' => UserRole::TEAM_MEMBER,
        'hourly_rate' => 100,
    ]);

    TimeLog::factory()->create([
        'project_id' => $project->id,
        'user_id' => $dev->id,
        'hours_spent' => 5, // 500 cost
        'date' => now()->toDateString(),
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson("/api/projects/{$project->id}/profitability");

    $response->assertStatus(200)
        ->assertJson([
            'summary' => [
                'agreed_price' => 1000,
                'total_cost' => 500,
                'gross_profit' => 500,
                'margin_percentage' => 50,
            ]
        ]);
});
