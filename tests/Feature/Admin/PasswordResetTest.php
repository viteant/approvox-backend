<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Mail\PasswordResetMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $teamMember;
    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $this->teamMember = User::factory()->teamMember()->create();
        $this->client = User::factory()->client()->create();
    }

    public function test_admin_can_reset_team_member_password(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->admin)->postJson("/api/admin/team/{$this->teamMember->id}/reset-password");

        $response->assertStatus(200)
                 ->assertJsonFragment(['message' => 'Password reset successfully. An email has been sent to the user.']);

        $this->teamMember->refresh();
        $this->assertTrue($this->teamMember->force_password_change);

        Mail::assertQueued(PasswordResetMail::class, function ($mail) {
            return $mail->hasTo($this->teamMember->email);
        });
    }

    public function test_admin_can_reset_client_password(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->admin)->postJson("/api/admin/clients/{$this->client->id}/reset-password");

        $response->assertStatus(200)
                 ->assertJsonFragment(['message' => 'Password reset successfully. An email has been sent to the client.']);

        $this->client->refresh();
        $this->assertTrue($this->client->force_password_change);

        Mail::assertQueued(PasswordResetMail::class, function ($mail) {
            return $mail->hasTo($this->client->email);
        });
    }

    public function test_non_admin_cannot_reset_passwords(): void
    {
        $response1 = $this->actingAs($this->teamMember)->postJson("/api/admin/team/{$this->teamMember->id}/reset-password");
        $response1->assertStatus(403);

        $response2 = $this->actingAs($this->teamMember)->postJson("/api/admin/clients/{$this->client->id}/reset-password");
        $response2->assertStatus(403);
    }

    public function test_cannot_reset_password_of_wrong_role(): void
    {
        // Try resetting client password via team endpoint
        $response1 = $this->actingAs($this->admin)->postJson("/api/admin/team/{$this->client->id}/reset-password");
        $response1->assertStatus(403);

        // Try resetting team password via client endpoint
        $response2 = $this->actingAs($this->admin)->postJson("/api/admin/clients/{$this->teamMember->id}/reset-password");
        $response2->assertStatus(403);
    }
}
