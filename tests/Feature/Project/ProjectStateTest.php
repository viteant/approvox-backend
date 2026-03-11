<?php

use App\Models\User;
use App\Enums\UserRole;
use App\Models\Project;
use App\Enums\ProjectStatus;
use App\Exceptions\InvalidProjectTransitionException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows valid transitions in the defined order', function () {
    $project = Project::factory()->create([
        'status' => ProjectStatus::PENDING,
    ]);

    $project->transitionTo(ProjectStatus::QUOTING);
    expect($project->status)->toBe(ProjectStatus::QUOTING);

    $project->transitionTo(ProjectStatus::PREPARING);
    expect($project->status)->toBe(ProjectStatus::PREPARING);
});

it('throws an exception for illegal transitions', function () {
    $project = Project::factory()->create([
        'status' => ProjectStatus::PENDING,
    ]);

    $this->expectException(InvalidProjectTransitionException::class);
    $project->transitionTo(ProjectStatus::COMPLETED);
});

it('restricts adjustment creation based on status', function () {
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $projectReviewing = Project::factory()->create([
        'status' => ProjectStatus::REVIEWING,
        'client_id' => $client->id,
    ]);

    $response = $this->actingAs($client, 'sanctum')
        ->postJson("/api/projects/{$projectReviewing->id}/adjustments", [
            'title' => 'Test Adjustment Title',
            'type' => 'SUGGESTION',
            'description' => 'Test adjustment',
        ]);

    $response->assertStatus(201);

    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $projectDeveloping = Project::factory()->create([
        'status' => ProjectStatus::DEVELOPING,
        'client_id' => $client->id,
    ]);

    $response = $this->actingAs($client, 'sanctum')
        ->postJson("/api/projects/{$projectDeveloping->id}/adjustments", [
            'title' => 'Forbidden Adjustment Title',
            'type' => 'SUGGESTION',
            'description' => 'Forbidden adjustment',
        ]);

    $response->assertStatus(403);
});
