<?php

use App\Models\User;
use App\Enums\UserRole;
use App\Models\Project;
use App\Enums\ProjectStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows a client to upload an image when creating an adjustment', function () {
    Storage::fake('public');
    
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'status' => ProjectStatus::REVIEWING
    ]);

    $file = UploadedFile::fake()->image('error.jpg');

    $response = $this->actingAs($client, 'sanctum')
        ->postJson("/api/projects/{$project->id}/adjustments", [
            'title' => 'UI Error',
            'type' => 'CORRECTION',
            'description' => 'See attached image',
            'files' => [$file]
        ]);

    $response->assertStatus(201);
    
    $adjustmentId = $response->json('data.id');
    $this->assertDatabaseHas('attachments', [
        'adjustment_id' => $adjustmentId,
        'file_name' => 'error.jpg'
    ]);

    Storage::disk('public')->assertExists('adjustments/' . $file->hashName());
});

it('blocks unauthorized users from downloading a project contract', function () {
    Storage::fake('local');
    
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $otherClient = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'contract_path' => 'contracts/project_1_contract.txt'
    ]);

    Storage::disk('local')->put('contracts/project_1_contract.txt', 'Sensitive Data');

    // Scenario 1: Unauthorized client
    $response = $this->actingAs($otherClient, 'sanctum')
        ->get("/api/projects/{$project->id}/contract/download");

    $response->assertStatus(403);

    // Scenario 2: Authorized client
    $response = $this->actingAs($client, 'sanctum')
        ->get("/api/projects/{$project->id}/contract/download");

    $response->assertStatus(200);
});

it('validates file size and extension', function () {
    Storage::fake('public');
    
    $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'status' => ProjectStatus::REVIEWING
    ]);

    // Test with invalid extension
    $file = UploadedFile::fake()->create('script.sh', 500);

    $response = $this->actingAs($client, 'sanctum')
        ->postJson("/api/projects/{$project->id}/adjustments", [
            'title' => 'Malicious upload',
            'type' => 'CORRECTION',
            'description' => 'Testing validation',
            'files' => [$file]
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['files.0']);
});
