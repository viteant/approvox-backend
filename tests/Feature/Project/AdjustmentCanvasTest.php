<?php

use App\Enums\AdjustmentStatus;
use App\Enums\AdjustmentType;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Adjustment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows a client to create an adjustment during the REVIEWING stage', function () {
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'status' => ProjectStatus::REVIEWING,
    ]);

    $response = $this->actingAs($client, 'sanctum')
        ->postJson("/api/projects/{$project->id}/adjustments", [
            'title' => 'Fix the logo size',
            'type' => AdjustmentType::CORRECTION->value,
            'description' => 'The logo is too small in the header.',
            'canvas_data' => ['x' => 100, 'y' => 200, 'color' => '#f00'],
        ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('adjustments', [
        'title' => 'Fix the logo size',
        'project_id' => $project->id,
        'reported_by_client_id' => $client->id,
        'canvas_data' => json_encode(['x' => 100, 'y' => 200, 'color' => '#f00']),
    ]);
});

it('blocks a client from creating an adjustment during the DEVELOPING stage', function () {
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'status' => ProjectStatus::DEVELOPING,
    ]);

    $response = $this->actingAs($client, 'sanctum')
        ->postJson("/api/projects/{$project->id}/adjustments", [
            'title' => 'New idea',
            'type' => AdjustmentType::SUGGESTION->value,
            'description' => 'We should add a dark mode.',
        ]);

    $response->assertStatus(403);
});

it('allows an admin to assign an adjustment to a developer', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $developer = User::factory()->create(['role' => UserRole::TEAM_MEMBER, 'is_active' => true]);
    $project = Project::factory()->create();
    $adjustment = Adjustment::factory()->create([
        'project_id' => $project->id,
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/adjustments/{$adjustment->id}", [
            'assigned_to_user_id' => $developer->id,
        ]);

    $response->assertStatus(200);
    expect($adjustment->fresh()->assigned_to_user_id)->toBe($developer->id);
});

it('transitions the adjustment status correctly', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $project = Project::factory()->create();
    $adjustment = Adjustment::factory()->create([
        'project_id' => $project->id,
        'status' => AdjustmentStatus::PENDING,
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/adjustments/{$adjustment->id}", [
            'status' => AdjustmentStatus::RESOLVED->value,
        ]);

    $response->assertStatus(200);
    expect($adjustment->fresh()->status)->toBe(AdjustmentStatus::RESOLVED);
});

it('returns the adjustment board grouped by status', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $project = Project::factory()->create();

    Adjustment::factory()->create([
        'project_id' => $project->id,
        'status' => AdjustmentStatus::PENDING,
        'reported_by_client_id' => User::factory()->create(['role' => UserRole::CLIENT])->id,
    ]);
    Adjustment::factory()->create([
        'project_id' => $project->id,
        'status' => AdjustmentStatus::IN_PROGRESS,
        'reported_by_client_id' => User::factory()->create(['role' => UserRole::CLIENT])->id,
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson("/api/projects/{$project->id}/adjustments");

    $response->assertStatus(200)
        ->assertJsonStructure(['data' => [['id', 'title', 'status', 'type']]]);
});
