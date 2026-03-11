<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Enums\UserRole;
use App\Mail\AdminProvisionedMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProvisionAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_successfully_creates_an_admin_user_via_artisan_command(): void
    {
        Mail::fake();

        $this->artisan('approvox:admin')
            ->expectsQuestion('What is the admin name?', 'Admin User')
            ->expectsQuestion('What is the admin email?', 'admin@approvox.com')
            ->expectsOutputToContain('Master Administrator provisioned successfully!')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'name' => 'Admin User',
            'email' => 'admin@approvox.com',
            'role' => UserRole::ADMIN->value,
            'is_active' => true,
            'force_password_change' => true,
        ]);

        $user = User::where('email', 'admin@approvox.com')->first();
        $this->assertNotNull($user->email_verified_at);

        Mail::assertSent(AdminProvisionedMail::class, function (AdminProvisionedMail $mail) {
            return $mail->hasTo('admin@approvox.com') &&
                   $mail->name === 'Admin User' &&
                   ! empty($mail->password);
        });
    }

    public function test_fails_if_the_email_is_invalid(): void
    {
        Mail::fake();

        $this->artisan('approvox:admin')
            ->expectsQuestion('What is the admin name?', 'Admin User')
            ->expectsQuestion('What is the admin email?', 'invalid-email')
            ->expectsOutput('The email address is invalid.')
            ->expectsQuestion('What is the admin email?', 'admin@approvox.com')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', ['email' => 'admin@approvox.com']);
    }

    public function test_fails_if_the_email_already_exists(): void
    {
        User::factory()->create(['email' => 'existing@approvox.com']);
        Mail::fake();

        $this->artisan('approvox:admin')
            ->expectsQuestion('What is the admin name?', 'Admin User')
            ->expectsQuestion('What is the admin email?', 'existing@approvox.com')
            ->expectsOutput('The email address is already taken.')
            ->expectsQuestion('What is the admin email?', 'admin@approvox.com')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', ['email' => 'admin@approvox.com']);
    }
}
