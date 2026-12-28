<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Step 1 of the login page: only the email. It says how this person logs in.
 * It does not log anyone in. Fortify still checks the password in step 2.
 */
class LoginEmailController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $email = Str::lower($request->string('email')->trim()->value());

        // "Sign up" and "Forgot your password?" fill it in again.
        $request->session()->put('loginEmail', $email);

        return response()->json(['method' => $this->methodFor(User::firstWhere('email', $email))]);
    }

    /**
     * Never tell more than this, such as the name or the role: anyone can ask.
     */
    private function methodFor(?User $user): string
    {
        return match (true) {
            $user === null => 'none',
            $user->password !== null => 'password',
            $this->canUseGoogle($user) => 'google',
            default => 'no-password',
        };
    }

    private function canUseGoogle(User $user): bool
    {
        return $user->google_id !== null
            && $user->hasRole(UserRole::Student)
            && filled(config('services.google.client_id'));
    }
}
