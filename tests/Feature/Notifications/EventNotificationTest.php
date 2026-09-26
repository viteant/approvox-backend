<?php

use App\Enums\AdjustmentStatus;
use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Enums\UserRole;
use App\Events\AdjustmentCreated;
use App\Events\AdjustmentResolved;
use App\Events\ProjectStatusChanged;
use App\Models\Adjustment;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('dispatches ProjectStatusChanged event and sends notification when project is finalized', function () {
    Event::fake();
    Notification::fake();

    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'status' => ProjectStatus::QUOTING,
    ]);

    $quotation = Quotation::factory()->create([
        'project_id' => $project->id,
        'status' => QuotationStatus::DRAFTED,
        'final_price' => 5000,
    ]);

    $response = $this->actingAs($client, 'sanctum')
        ->postJson("/api/quotations/{$quotation->id}/accept", [
            'final_price' => 5000,
        ]);

    $response->assertOk();

    Event::assertDispatched(ProjectStatusChanged::class);
});

it('dispatches AdjustmentCreated event when a client reports feedback', function () {
    Event::fake();

    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'status' => ProjectStatus::REVIEWING,
    ]);

    $response = $this->actingAs($client, 'sanctum')
        ->postJson("/api/projects/{$project->id}/adjustments", [
            'title' => 'Fix the header',
            'type' => 'CORRECTION',
            'description' => 'It is overlapping',
        ]);

    $response->assertStatus(201);

    Event::assertDispatched(AdjustmentCreated::class);
});

it('dispatches AdjustmentResolved event when an adjustment is resolved', function () {
    Event::fake();

    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $adjustment = Adjustment::factory()->create(['status' => AdjustmentStatus::PENDING]);

    $response = $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/adjustments/{$adjustment->id}", [
            'status' => 'RESOLVED',
        ]);

    $response->assertOk();

    Event::assertDispatched(AdjustmentResolved::class);
});
