<?php

use App\Models\User;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\Milestone;
use App\Enums\ProjectStatus;
use App\Enums\PaymentTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('updates project price when a quotation is accepted', function () {
    Storage::fake('private');
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $project = Project::factory()->create([
        'status' => ProjectStatus::QUOTING,
    ]);
    $quotation = Quotation::factory()->create([
        'project_id' => $project->id,
        'proposed_price' => 1000.00,
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->postJson("/api/quotations/{$quotation->id}/accept", [
            'final_price' => 950.00,
        ]);

    $response->assertStatus(200);
    
    $project->refresh();
    expect((float) $project->agreed_price)->toBe(950.00);
    expect($project->status)->toBe(ProjectStatus::PREPARING);
});

it('prevents moving to DEVELOPING if milestones do not match the total price', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $project = Project::factory()->create([
        'status' => ProjectStatus::PREPARING,
        'agreed_price' => 1000.00,
        'payment_term' => PaymentTerm::MILESTONES,
    ]);

    // Add milestones that don't match (sum = 800)
    Milestone::factory()->create(['project_id' => $project->id, 'fixed_amount' => 500]);
    Milestone::factory()->create(['project_id' => $project->id, 'fixed_amount' => 300]);

    // Transition should fail via API
    $response = $this->actingAs($admin, 'sanctum')
        ->postJson("/api/projects/{$project->id}/start-development");

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['milestones']);

    // Add another milestone to match (sum = 1000)
    Milestone::factory()->create(['project_id' => $project->id, 'fixed_amount' => 200]);
    
    $response = $this->actingAs($admin, 'sanctum')
        ->postJson("/api/projects/{$project->id}/start-development");

    $response->assertStatus(200);
    $project->refresh();
    expect($project->status)->toBe(ProjectStatus::DEVELOPING);
});

it('records the digital signature timestamp when the client accepts the quote', function () {
    Storage::fake('private');
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $project = Project::factory()->create([
        'status' => ProjectStatus::QUOTING,
        'title' => 'Contract Test Project',
    ]);
    $quotation = Quotation::factory()->create([
        'project_id' => $project->id,
    ]);

    $response = $this->actingAs($admin, 'sanctum')
        ->postJson("/api/quotations/{$quotation->id}/accept", [
            'final_price' => 1200.00,
        ]);

    $response->assertStatus(200);
    
    $project->refresh();
    expect($project->signed_at)->not->toBeNull();
    expect($project->contract_path)->not->toBeNull();
    
    Storage::disk('private')->assertExists($project->contract_path);
});
