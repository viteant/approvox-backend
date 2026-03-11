<?php

use App\Models\User;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\TimeLog;
use App\Models\Adjustment;
use App\Models\Milestone;
use App\Enums\ProjectStatus;
use App\Enums\AdjustmentStatus;
use App\Enums\MilestoneStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns the correct financial totals for the admin', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $teamMember = User::factory()->create(['role' => UserRole::TEAM_MEMBER, 'hourly_rate' => 50]);
    
    $project = Project::factory()->create([
        'agreed_price' => 1000,
        'status' => ProjectStatus::DEVELOPING
    ]);

    TimeLog::factory()->create([
        'project_id' => $project->id,
        'user_id' => $teamMember->id,
        'hours_spent' => 10 // Cost: 10 * 50 = 500
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/dashboard');

    $response->assertOk()
        ->assertJsonPath('data.financialHealth.totalAgreedPrice', 1000)
        ->assertJsonPath('data.financialHealth.totalActualCost', 500)
        ->assertJsonPath('data.financialHealth.grossProfit', 500);
});

it('forbids a client or team member from accessing the admin dashboard', function () {
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $teamMember = User::factory()->create(['role' => UserRole::TEAM_MEMBER, 'is_active' => true]);

    $this->actingAs($client, 'sanctum')
        ->getJson('/api/admin/dashboard')
        ->assertStatus(403);

    $this->actingAs($teamMember, 'sanctum')
        ->getJson('/api/admin/dashboard')
        ->assertStatus(403);
});

it('accurately counts pending adjustments per developer', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $member = User::factory()->create(['role' => UserRole::TEAM_MEMBER]);
    
    Adjustment::factory()->create([
        'assigned_to_user_id' => $admin->id,
        'status' => AdjustmentStatus::PENDING
    ]);

    Adjustment::factory()->create([
        'assigned_to_user_id' => $member->id,
        'status' => AdjustmentStatus::IN_PROGRESS
    ]);

    Adjustment::factory()->create([
        'assigned_to_user_id' => $member->id,
        'status' => AdjustmentStatus::RESOLVED // Should not be counted
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/dashboard');

    $response->assertOk();
    
    $stats = $response->json('data.teamCapacity');
    
    $adminStats = collect($stats)->firstWhere('id', $admin->id);
    $memberStats = collect($stats)->firstWhere('id', $member->id);

    expect($adminStats['pendingAdjustmentsCount'])->toBe(1);
    expect($memberStats['pendingAdjustmentsCount'])->toBe(1);
});

it('calculates the revenue forecast correctly', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    
    // Project in DEVELOPING
    $project1 = Project::factory()->create(['status' => ProjectStatus::DEVELOPING]);
    Milestone::factory()->create([
        'project_id' => $project1->id,
        'fixed_amount' => 300,
        'status' => MilestoneStatus::PENDING
    ]);

    // Project in REVIEWING
    $project2 = Project::factory()->create(['status' => ProjectStatus::REVIEWING]);
    Milestone::factory()->create([
        'project_id' => $project2->id,
        'fixed_amount' => 200,
        'status' => MilestoneStatus::APPROVED_BY_CLIENT
    ]);

    // Project in COMPLETED (should not be counted in forecast)
    $project3 = Project::factory()->create(['status' => ProjectStatus::COMPLETED]);
    Milestone::factory()->create([
        'project_id' => $project3->id,
        'fixed_amount' => 500,
        'status' => MilestoneStatus::PENDING
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson('/api/admin/dashboard');

    $response->assertOk()
        ->assertJsonPath('data.revenueForecast', 500);
});
