<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Mail\AdminProvisionedMail;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\text;

class ProvisionAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'approvox:admin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Provision the initial administrator for the instance.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = text(
            label: 'What is the admin name?',
            placeholder: 'John Doe',
            required: true
        );

        do {
            $email = text(
                label: 'What is the admin email?',
                placeholder: 'admin@example.com',
                required: true,
            );

            $validator = Validator::make(['email' => $email], [
                'email' => 'required|email|unique:users,email',
            ], [
                'email.unique' => 'The email address is already taken.',
                'email.email' => 'The email address is invalid.',
            ]);

            if ($validator->fails()) {
                $this->error($validator->errors()->first());
            }
        } while ($validator->fails());

        $password = Str::random(12);

        /** @var User $user */
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => UserRole::ADMIN,
            'job_title' => 'Agency Owner',
            'is_active' => true,
            'force_password_change' => true,
        ]);

        $user->markEmailAsVerified();

        Mail::to($user->email)->send(new AdminProvisionedMail(
            name: $name,
            email: $email,
            password: $password
        ));

        $this->components->info('Master Administrator provisioned successfully!');
        $this->components->bulletList([
            "Name: {$name}",
            "Email: {$email}",
            "Password: {$password}",
            'Role: Administrator',
        ]);

        return self::SUCCESS;
    }
}
