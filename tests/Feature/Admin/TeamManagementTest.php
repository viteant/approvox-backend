<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Enums\UserRole;
use App\Models\TimeLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_hourly_rate_in_team_resource(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $member = User::factory()->create([
            'role' => UserRole::TEAM_MEMBER,
            'hourly_rate' => 50.00,
            'is_active' => true
        ]);

        $response = $this->withoutExceptionHandling()
            ->actingAs($admin)
            ->getJson('/api/admin/team');

        $response->assertStatus(200)
            ->assertJsonPath('data.1.hourlyRate', "50.00");
    }

    public function test_non_admin_cannot_see_hourly_rate_in_team_resource(): void
    {
        $member1 = User::factory()->create(['role' => UserRole::TEAM_MEMBER, 'is_active' => true]);
        $member2 = User::factory()->create([
            'role' => UserRole::TEAM_MEMBER,
            'hourly_rate' => 50.00,
            'is_active' => true
        ]);

        $response = $this->actingAs($member1)
            ->getJson('/api/admin/team');

        $response->assertStatus(200)
            ->assertJsonMissing(['hourlyRate' => "50.00"]);
    }

    public function test_cannot_delete_team_member_with_active_time_logs(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $member = User::factory()->create(['role' => UserRole::TEAM_MEMBER, 'is_active' => true]);
        
        // Use a generic logic to create a log or factory
        \App\Models\TimeLog::factory()->create(['user_id' => $member->id]);

        $response = $this->withoutExceptionHandling()
            ->actingAs($admin)
            ->deleteJson("/api/admin/team/{$member->id}");

        $response->assertStatus(422)
            ->assertJson(['code' => 'ACTIVE_LOGS_FOUND']);
        
        $this->assertDatabaseHas('users', ['id' => $member->id, 'deleted_at' => null]);
    }

    public function test_admin_can_soft_delete_team_member_without_logs(): void
    {
        $admin = User::factory()->create(['role' => UserRole::ADMIN, 'is_active' => true]);
        $member = User::factory()->create(['role' => UserRole::TEAM_MEMBER, 'is_active' => true]);

        $response = $this->actingAs($admin)
            ->deleteJson("/api/admin/team/{$member->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('users', ['id' => $member->id]);
    }
}
