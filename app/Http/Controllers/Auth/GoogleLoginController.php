<?php

namespace App\Http\Controllers\Auth;

use App\Actions\FindOrCreateGoogleUser;
use App\Exceptions\GoogleLoginRefused;
use App\Http\Controllers\Controller;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse as GoogleRedirect;

class GoogleLoginController extends Controller
{
    /**
     * Send the student to Google.
     */
    public function redirect(): GoogleRedirect
    {
        abort_if(blank(config('services.google.client_id')), 404);

        return $this->google()->redirect();
    }

    /**
     * The student comes back from Google.
     */
    public function callback(Request $request, FindOrCreateGoogleUser $findOrCreateUser): RedirectResponse
    {
        abort_if(blank(config('services.google.client_id')), 404);

        // The student pressed "Cancel" at Google.
        if ($request->has('error')) {
            return to_route('login');
        }

        try {
            /** @var GoogleUser $google */
            $google = $this->google()->user();
            $user = $findOrCreateUser($google);
        } catch (GoogleLoginRefused $exception) {
            return $this->backToLogin($exception->getMessage());
        } catch (InvalidStateException) {
            return $this->backToLogin(__('The Google login took too long. Please try again.'));
        } catch (GuzzleException $exception) {
            report($exception);

            return $this->backToLogin(__('Google did not answer. Please try again.'));
        }

        // Google replaces the password, not the second step.
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => true]);
            TwoFactorAuthenticationChallenged::dispatch($user);

            return to_route('two-factor.login');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Google sends the student back to APP_URL. On a developer's computer that is
     * a .test address, which Google refuses, so there it is the address in use.
     */
    private function google(): Provider
    {
        $google = Socialite::driver('google');

        if (app()->isLocal() && $google instanceof AbstractProvider) {
            $google->redirectUrl(route('google.callback'));
        }

        return $google;
    }

    private function backToLogin(string $error): RedirectResponse
    {
        return to_route('login')->with('loginError', $error);
    }
}
