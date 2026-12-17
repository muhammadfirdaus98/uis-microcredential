<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;

/**
 * New staff open the link in their invitation email and choose a password. The
 * link works for a week, and only until the password is set.
 */
class InvitationController extends Controller
{
    public function __invoke(Request $request, User $user): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return to_route('login')->with('loginError', __('This invitation has expired. Please ask the admin to send a new one.'));
        }

        if (! $user->needsPassword()) {
            return to_route('login')->with('loginError', __('This invitation was already used. Please log in.'));
        }

        // The admin who tests the link is still logged in on the same computer.
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
        }

        return to_route('password.reset', [
            'token' => Password::broker()->createToken($user),
            'email' => $user->email,
        ]);
    }
}
