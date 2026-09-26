<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_projects(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::ADMIN, 'is_active' => true]);
        \App\Models\Project::factory()->count(3)->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/projects');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_soft_delete_toggles_is_active(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::ADMIN, 'is_active' => true]);
        $project = \App\Models\Project::factory()->create(['is_active' => true]);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/projects/{$project->id}");

        $response->assertStatus(200);

        $this->assertSoftDeleted('projects', ['id' => $project->id]);

        $project->refresh();
        $this->assertFalse($project->is_active);
    }

    public function test_time_log_guard_by_status(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::ADMIN, 'is_active' => true]);
        $project = \App\Models\Project::factory()->create(['status' => \App\Enums\ProjectStatus::PENDING]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/projects/{$project->id}/time-logs", [
                'hours_spent' => 1,
                'date' => now()->toDateString(),
                'description' => 'Test log',
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => 'Time logs are only allowed during DEVELOPING or REVIEWING statuses.']);

        $project->update(['status' => \App\Enums\ProjectStatus::DEVELOPING]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/projects/{$project->id}/time-logs", [
                'hours_spent' => 1,
                'date' => now()->toDateString(),
                'description' => 'Test log',
            ]);

        $response->assertStatus(201);
    }

    public function test_profitability_restricted_to_admin(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::ADMIN, 'is_active' => true]);
        $teamMember = \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::TEAM_MEMBER, 'is_active' => true]);
        $project = \App\Models\Project::factory()->create();

        $this->actingAs($teamMember, 'sanctum')
            ->getJson("/api/projects/{$project->id}/profitability")
            ->assertStatus(403);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/projects/{$project->id}/profitability")
            ->assertStatus(200);
    }

    public function test_force_password_change_middleware(): void
    {
        $user = \App\Models\User::factory()->create([
            'force_password_change' => true,
            'is_active' => true,
        ]);

        // Attempt to list projects
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/projects')
            ->assertStatus(403)
            ->assertJsonFragment(['code' => 'FORCE_PASSWORD_CHANGE']);

        // Attempt to update password
        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/user/password', [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])->assertStatus(200);
    }

    public function test_can_update_project(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => \App\Enums\UserRole::ADMIN, 'is_active' => true]);
        $project = \App\Models\Project::factory()->create([
            'title' => 'Original Title',
            'description' => 'Original Description',
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/projects/{$project->id}", [
                'title' => 'New Awesome Title',
                'description' => 'Updated Description',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'New Awesome Title');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'title' => 'New Awesome Title',
            'description' => 'Updated Description',
        ]);
    }
}
