<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The security page asks for the current password first. Students who only use
 * Google have none, so they would be stuck there.
 */
class EnsureAccountHasPassword
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->password === null) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('You log in with Google, so there is no password here.')]);

            return to_route('profile.edit');
        }

        return $next($request);
    }
}
