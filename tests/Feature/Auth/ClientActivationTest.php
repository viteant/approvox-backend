<?php

use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('activates a client account with a valid signed URL', function () {
    $user = User::factory()->create([
        'is_active' => false,
    ]);

    $activationUrl = URL::temporarySignedRoute(
        'client.activate',
        now()->addHours(24),
        ['user' => $user->id]
    );

    // Get the path part for postJson
    $path = parse_url($activationUrl, PHP_URL_PATH) . '?' . parse_url($activationUrl, PHP_URL_QUERY);

    $response = $this->postJson($path, [
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ]);

    $response->assertStatus(200)
        ->assertJson(['message' => 'Account activated successfully. You can now login.']);

    $user->refresh();
    expect($user->is_active)->toBeTrue();
    expect(Hash::check('new-password-123', $user->password))->toBeTrue();
});

it('forbids activation if the signature is invalid or tampered with', function () {
    $user = User::factory()->create([
        'is_active' => false,
    ]);

    $activationUrl = URL::temporarySignedRoute(
        'client.activate',
        now()->addHours(24),
        ['user' => $user->id]
    );

    // Tamper with the signature
    $tamperedUrl = $activationUrl . 'tampered';
    $path = parse_url($tamperedUrl, PHP_URL_PATH) . '?' . parse_url($tamperedUrl, PHP_URL_QUERY);

    $response = $this->postJson($path, [
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ]);

    $response->assertStatus(403);
});

it('validates the password requirements during activation', function () {
    $user = User::factory()->create([
        'is_active' => false,
    ]);

    $activationUrl = URL::temporarySignedRoute(
        'client.activate',
        now()->addHours(24),
        ['user' => $user->id]
    );

    $path = parse_url($activationUrl, PHP_URL_PATH) . '?' . parse_url($activationUrl, PHP_URL_QUERY);

    $response = $this->postJson($path, [
        'password' => 'short',
        'password_confirmation' => 'different',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});
