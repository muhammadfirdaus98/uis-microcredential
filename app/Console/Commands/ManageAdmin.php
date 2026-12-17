<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * The only way to make an admin. The admin panel cannot do it, so one stolen
 * admin login cannot create more admins.
 */
#[Signature('user:admin {--remove : Take the admin role away}')]
#[Description('Create an admin, or take the admin role away')]
class ManageAdmin extends Command
{
    use PasswordValidationRules;

    public function handle(): int
    {
        $email = Str::lower(text('Email address', required: true, validate: ['email' => 'email|max:255']));
        $user = User::query()->where('email', $email)->first();

        return $this->option('remove') ? $this->removeAdmin($user) : $this->makeAdmin($user, $email);
    }

    private function makeAdmin(?User $user, string $email): int
    {
        if ($user?->hasRole(UserRole::Admin)) {
            $this->info("{$user->name} is already an admin.");

            return self::SUCCESS;
        }

        if ($user !== null && ! confirm("{$user->name} already has an account as {$user->role->getLabel()}. Make this person an admin?", default: false)) {
            return self::FAILURE;
        }

        $user ??= new User(['name' => text('Full name', required: true, validate: ['name' => 'max:255']), 'email' => $email]);

        if ($user->password === null) {
            $user->password = password('Password', required: true, validate: ['password' => ['required', 'string', Password::default()]]);
        }

        $user->role = UserRole::Admin;
        $user->email_verified_at ??= now();
        $user->save();

        $this->info("{$user->name} is now an admin, and can log in with {$user->email}.");

        return self::SUCCESS;
    }

    private function removeAdmin(?User $user): int
    {
        if (! $user?->hasRole(UserRole::Admin)) {
            $this->error('There is no admin with this email.');

            return self::FAILURE;
        }

        $user->role = UserRole::Student;
        $user->save();

        $this->info("{$user->name} is no longer an admin.");

        return self::SUCCESS;
    }
}
