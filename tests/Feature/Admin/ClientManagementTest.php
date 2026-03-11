<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Project;
use App\Enums\UserRole;
use App\Enums\ClientStatus;
use App\Enums\ProjectStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_automatically_pauses_client_projects_when_client_is_deactivated(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $client = User::factory()->create([
            'role' => UserRole::CLIENT,
            'is_active' => true,
            'client_status' => ClientStatus::ACTIVE
        ]);

        $project = Project::factory()->create([
            'client_id' => $client->id,
            'status' => ProjectStatus::DEVELOPING
        ]);

        $response = $this->withoutExceptionHandling()
            ->actingAs($admin)
            ->deleteJson("/api/admin/clients/{$client->id}");
        
        $response->assertStatus(200);

        $client->refresh();
        $this->assertFalse($client->is_active);
        $this->assertEquals(ClientStatus::INACTIVE, $client->client_status);

        $project->refresh();
        $this->assertEquals(ProjectStatus::CANCELLED, $project->status);
    }

    public function test_client_cannot_access_team_endpoints(): void
    {
        $client = User::factory()->create(['role' => UserRole::CLIENT, 'is_active' => true]);

        $response = $this->actingAs($client)
            ->getJson('/api/admin/team');

        $response->assertStatus(403);
    }
}
