<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\UserRole;
use App\Mail\ClientInvitationMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class InviteClientAction
{
    public function execute(string $name, string $email): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(Str::random(32)),
            'role' => UserRole::CLIENT,
            'is_active' => false,
        ]);

        $activationUrl = URL::temporarySignedRoute(
            'client.activate',
            now()->addHours(48),
            ['user' => $user->id]
        );

        Mail::to($user->email)->send(new ClientInvitationMail($activationUrl));

        return $user;
    }
}
