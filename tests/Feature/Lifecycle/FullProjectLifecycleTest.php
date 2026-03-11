<?php

declare(strict_types=1);

namespace Tests\Feature\Lifecycle;

use App\Enums\AdjustmentStatus;
use App\Enums\AdjustmentType;
use App\Enums\MilestoneStatus;
use App\Enums\PaymentTerm;
use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Enums\UserRole;
use App\Models\Adjustment;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use App\Services\Financial\ProfitabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('completes a full project lifecycle from invitation to final profitability', function () {
    Storage::fake('local');
    Storage::fake('private');
    Event::fake();

    // 1. Setup: Admin and Team Member
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);
    $teamMember = User::factory()->create([
        'role' => UserRole::TEAM_MEMBER,
        'hourly_rate' => 50.00
    ]);

    // 2. Client Invitation & Activation
    $client = User::factory()->create([
        'role' => UserRole::CLIENT,
        'is_active' => false,
    ]);

    $activationUrl = URL::temporarySignedRoute(
        'client.activate',
        now()->addHours(24),
        ['user' => $client->id]
    );

    $path = parse_url($activationUrl, PHP_URL_PATH) . '?' . parse_url($activationUrl, PHP_URL_QUERY);

    $this->postJson($path, [
        'password' => 'SecurePass123!',
        'password_confirmation' => 'SecurePass123!',
    ])->assertStatus(200);

    $client->refresh();
    expect($client->is_active)->toBeTrue();
    expect(Hash::check('SecurePass123!', $client->password))->toBeTrue();

    // 3. Project Creation
    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/projects', [
            'client_id' => $client->id,
            'title' => 'Lifecycle Test Project',
            'description' => 'A project for integration testing.',
            'payment_term' => PaymentTerm::MILESTONES->value,
        ])->assertStatus(201);

    $project = Project::latest()->first();
    expect($project->status)->toBe(ProjectStatus::PENDING);

    // 4. Quotation & Finalization
    $project->transitionTo(ProjectStatus::QUOTING);
    $project->save();

    $quotation = Quotation::create([
        'project_id' => $project->id,
        'proposed_price' => 2000.00,
        'status' => QuotationStatus::PENDING_CLIENT,
    ]);

    $this->actingAs($client, 'sanctum')
        ->postJson("/api/quotations/{$quotation->id}/accept", [
            'final_price' => 1800.00,
        ])->assertStatus(200);

    $project->refresh();
    expect($project->status)->toBe(ProjectStatus::PREPARING);
    expect((float) $project->agreed_price)->toBe(1800.00);
    expect($project->signed_at)->not->toBeNull();
    expect($project->contract_path)->not->toBeNull();
    Storage::disk('private')->assertExists($project->contract_path);

    // 5. Milestones & Transition to Developing
    // First, verify transition fails if milestones don't match
    $this->actingAs($admin, 'sanctum')
        ->postJson("/api/projects/{$project->id}/start-development")
        ->assertStatus(422);

    $project->milestones()->create([
        'title' => 'Kickoff',
        'percentage_allocation' => 50.00,
        'fixed_amount' => 900.00,
        'status' => MilestoneStatus::PENDING,
    ]);
    $project->milestones()->create([
        'title' => 'Delivery',
        'percentage_allocation' => 50.00,
        'fixed_amount' => 900.00,
        'status' => MilestoneStatus::PENDING,
    ]);

    $this->actingAs($admin, 'sanctum')
        ->postJson("/api/projects/{$project->id}/start-development")
        ->assertStatus(200);

    expect($project->fresh()->status)->toBe(ProjectStatus::DEVELOPING);

    // 6. Time Logging & Profitability
    $this->actingAs($teamMember, 'sanctum')
        ->postJson("/api/projects/{$project->id}/time-logs", [
            'hours_spent' => 5.0,
            'date' => now()->toDateString(),
            'description' => 'Developed core features.',
        ])->assertStatus(201);

    $response = $this->actingAs($admin, 'sanctum')
        ->getJson("/api/projects/{$project->id}/profitability");

    $response->assertStatus(200);
    $summary = $response->json('summary');
    
    // Revenue: 1800. Cost: 5 * 50 = 250. Profit: 1550. Margin: (1550/1800)*100 = 86.11%
    expect((float) $summary['total_cost'])->toBe(250.0);
    expect((float) $summary['gross_profit'])->toBe(1550.0);
    expect(round((float) $summary['margin_percentage'], 2))->toBe(86.11);

    // 7. Feedback & Adjustments
    $project->refresh();
    $project->transitionTo(ProjectStatus::REVIEWING);
    $project->save();

    $this->actingAs($client, 'sanctum')
        ->postJson("/api/projects/{$project->id}/adjustments", [
            'title' => 'UI Correction',
            'type' => AdjustmentType::CORRECTION->value,
            'description' => 'Fix the spacing.',
            'files' => [UploadedFile::fake()->image('bug.png')],
        ])->assertStatus(201);

    $adjustment = Adjustment::latest()->first();
    expect($adjustment->status)->toBe(AdjustmentStatus::PENDING);

    $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/adjustments/{$adjustment->id}", [
            'status' => AdjustmentStatus::RESOLVED->value,
            'assigned_to_user_id' => $teamMember->id,
        ])->assertStatus(200);

    expect($adjustment->fresh()->status)->toBe(AdjustmentStatus::RESOLVED);

    // 8. Final Completion
    $project->transitionTo(ProjectStatus::APPROVING);
    $project->transitionTo(ProjectStatus::COMPLETED);
    $project->save();

    expect($project->fresh()->is_locked)->toBeTrue();
});
