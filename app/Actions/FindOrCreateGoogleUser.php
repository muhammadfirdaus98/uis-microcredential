<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Exceptions\GoogleLoginRefused;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as GoogleUser;

/**
 * Decides which account a Google login belongs to. Google login is for students
 * only: staff use a password, which an admin can have reset.
 */
class FindOrCreateGoogleUser
{
    /**
     * @throws GoogleLoginRefused
     */
    public function __invoke(GoogleUser $google): User
    {
        $email = Str::lower((string) $google->getEmail());

        if ($email === '' || ! filter_var($google->user['email_verified'] ?? false, FILTER_VALIDATE_BOOL)) {
            throw new GoogleLoginRefused(__('Your Google account has no verified email address.'));
        }

        return DB::transaction(function () use ($google, $email): User {
            $user = User::query()->where('google_id', $google->getId())->first()
                ?? $this->findByEmail($email, (string) $google->getId());

            if ($user !== null && ! $user->hasRole(UserRole::Student)) {
                throw new GoogleLoginRefused(__('Staff log in with email and password. If you have no password yet, choose "Forgot your password?".'));
            }

            return $user ?? $this->create($google, $email);
        });
    }

    /**
     * Links Google to an account that already uses this email.
     */
    private function findByEmail(string $email, string $googleId): ?User
    {
        $user = User::query()->where('email', $email)->lockForUpdate()->first();

        if ($user === null || ! $user->hasRole(UserRole::Student)) {
            return $user;
        }

        if (! $user->hasVerifiedEmail()) {
            // Anyone can register with an email that is not theirs and wait for the real
            // owner. Never join that account: whoever made it still knows the password.
            if ($user->enrolments()->exists()) {
                throw new GoogleLoginRefused(__('This email is already used by another account. Please contact us.'));
            }

            $user->delete();

            return null;
        }

        if ($user->google_id !== null) {
            throw new GoogleLoginRefused(__('This email is already linked to another Google account.'));
        }

        $user->google_id = $googleId;
        $user->save();

        return $user;
    }

    private function create(GoogleUser $google, string $email): User
    {
        $user = new User([
            'name' => Str::limit($google->getName() ?: Str::before($email, '@'), 255, ''),
            'email' => $email,
        ]);
        $user->google_id = (string) $google->getId();
        $user->email_verified_at = now(); // Google already checked it
        $user->save();

        return $user;
    }
}
