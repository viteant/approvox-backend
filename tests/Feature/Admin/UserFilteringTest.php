<?php

use App\Models\User;
use App\Enums\UserRole;
use App\Enums\ClientStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserFilteringTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'name' => 'Admin User',
            'role' => UserRole::ADMIN,
            'is_active' => true
        ]);
    }

    public function test_can_search_team_members_by_multiple_fields(): void
    {
        User::factory()->create(['name' => 'John Developer', 'email' => 'john@test.com', 'role' => UserRole::TEAM_MEMBER]);
        User::factory()->create(['name' => 'Alice Designer', 'job_title' => 'UI Expert', 'role' => UserRole::TEAM_MEMBER]);
        User::factory()->create(['name' => 'Bob Manager', 'role' => UserRole::TEAM_MEMBER]);

        // Search by name
        $response = $this->actingAs($this->admin)->getJson('/api/admin/team?search=John');
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        // Search by job title
        $response = $this->actingAs($this->admin)->getJson('/api/admin/team?search=Expert');
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        // Search by email
        $response = $this->actingAs($this->admin)->getJson('/api/admin/team?search=john@test.com');
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_can_sort_team_members(): void
    {
        User::factory()->create(['name' => 'Zebra', 'role' => UserRole::TEAM_MEMBER]);
        User::factory()->create(['name' => 'Alpha', 'role' => UserRole::TEAM_MEMBER]);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/team?sort_by=name&sort_order=asc');
        $this->assertEquals('Alpha', $response->json('data.1.name')); // data.0 is the admin

        $response = $this->actingAs($this->admin)->getJson('/api/admin/team?sort_by=name&sort_order=desc');
        $this->assertEquals('Zebra', $response->json('data.0.name'));
    }

    public function test_team_pagination(): void
    {
        User::factory()->count(20)->create(['role' => UserRole::TEAM_MEMBER]);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/team?per_page=5');
        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonStructure(['meta' => ['current_page', 'last_page', 'total']]);
    }

    public function test_can_search_clients_by_multiple_fields(): void
    {
        User::factory()->create([
            'name' => 'Client A',
            'company_name' => 'Acme Corp',
            'tax_id' => 'TAX123',
            'role' => UserRole::CLIENT
        ]);
        User::factory()->create([
            'name' => 'Client B',
            'company_name' => 'Globex',
            'tax_id' => 'TAX456',
            'role' => UserRole::CLIENT
        ]);

        // Search by company
        $response = $this->actingAs($this->admin)->getJson('/api/admin/clients?search=Acme');
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        // Search by tax ID
        $response = $this->actingAs($this->admin)->getJson('/api/admin/clients?search=TAX456');
        $response->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_can_sort_clients(): void
    {
        User::factory()->create(['company_name' => 'Zebra Inc', 'role' => UserRole::CLIENT]);
        User::factory()->create(['company_name' => 'Alpha Inc', 'role' => UserRole::CLIENT]);

        $response = $this->actingAs($this->admin)->getJson('/api/admin/clients?sort_by=company_name&sort_order=asc');
        $this->assertEquals('Alpha Inc', $response->json('data.0.companyName'));

        $response = $this->actingAs($this->admin)->getJson('/api/admin/clients?sort_by=company_name&sort_order=desc');
        $this->assertEquals('Zebra Inc', $response->json('data.0.companyName'));
    }
}
