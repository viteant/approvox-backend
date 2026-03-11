<?php

use App\Models\User;
use App\Enums\UserRole;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows an admin to create a project', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);

    $payload = [
        'client_id' => $client->id,
        'title' => 'Test Project',
        'description' => 'Project Description',
        'payment_term' => \App\Enums\PaymentTerm::MILESTONES->value,
    ];

    $response = $this->actingAs($admin, 'sanctum')
        ->postJson('/api/projects', $payload);

    $response->assertStatus(201)
        ->assertJsonPath('data.title', 'Test Project');

    $this->assertDatabaseHas('projects', [
        'title' => 'Test Project',
        'client_id' => $client->id,
    ]);
});

it('forbids a client from creating a project', function () {
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $anotherClient = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);

    $payload = [
        'client_id' => $anotherClient->id,
        'title' => 'Unauthorized Project',
        'payment_term' => \App\Enums\PaymentTerm::MILESTONES->value,
    ];

    $response = $this->actingAs($client, 'sanctum')
        ->postJson('/api/projects', $payload);

    $response->assertStatus(403);
});

it('requires authentication to create a project', function () {
    $response = $this->postJson('/api/projects', [
        'title' => 'Unauthenticated Project',
    ]);

    $response->assertStatus(401);
});

it('validates required fields for project creation', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);

    $response = $this->actingAs($admin, 'sanctum')
        ->postJson('/api/projects', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['client_id', 'title', 'payment_term']);
});

it('validates that client_id must exist and belong to a user with client role', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
    $teamMember = User::factory()->create(['role' => UserRole::TEAM_MEMBER, 'is_active' => true]);

    // Test non-existent user
    $response = $this->actingAs($admin, 'sanctum')
        ->postJson('/api/projects', [
            'client_id' => 999,
            'title' => 'Invalid Client',
            'payment_term' => \App\Enums\PaymentTerm::MILESTONES->value,
        ]);
    $response->assertJsonValidationErrors(['client_id']);

    // Test user with wrong role
    $response = $this->actingAs($admin, 'sanctum')
        ->postJson('/api/projects', [
            'client_id' => $teamMember->id,
            'title' => 'Not a Client',
            'payment_term' => \App\Enums\PaymentTerm::MILESTONES->value,
        ]);
    $response->assertJsonValidationErrors(['client_id']);
});
