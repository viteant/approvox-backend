<?php

use App\Enums\MilestoneStatus;
use App\Enums\PaymentTerm;
use App\Enums\UserRole;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns the correct financial summary for a project with milestones', function () {
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'agreed_price' => 1000,
        'payment_term' => PaymentTerm::MILESTONES,
    ]);

    Milestone::factory()->create([
        'project_id' => $project->id,
        'percentage_allocation' => 50,
        'status' => MilestoneStatus::PAID,
    ]);

    Milestone::factory()->create([
        'project_id' => $project->id,
        'percentage_allocation' => 50,
        'status' => MilestoneStatus::PENDING,
    ]);

    $response = $this->actingAs($client, 'sanctum')
        ->getJson("/api/projects/{$project->id}/invoice");

    $response->assertStatus(200)
        ->assertJson([
            'data' => [
                'project_id' => $project->id,
                'agreed_price' => 1000,
                'total_paid' => 500,
                'total_pending' => 500,
                'payment_term' => PaymentTerm::MILESTONES->value,
            ],
        ])
        ->assertJsonCount(2, 'data.milestones');
});

it('defaults to full amount pending if no milestones are set', function () {
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'agreed_price' => 2000,
        'payment_term' => PaymentTerm::CASH_ON_DELIVERY,
    ]);

    $response = $this->actingAs($client, 'sanctum')
        ->getJson("/api/projects/{$project->id}/invoice");

    $response->assertStatus(200)
        ->assertJson([
            'data' => [
                'project_id' => $project->id,
                'agreed_price' => 2000,
                'total_paid' => 0,
                'total_pending' => 2000,
            ],
        ]);
});

it('prevents unauthorized users from seeing the invoice', function () {
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $otherClient = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);

    $project = Project::factory()->create([
        'client_id' => $client->id,
        'agreed_price' => 1000,
    ]);

    $response = $this->actingAs($otherClient, 'sanctum')
        ->getJson("/api/projects/{$project->id}/invoice");

    $response->assertStatus(403);
});
