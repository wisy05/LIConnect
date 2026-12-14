<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts a portal to one role: ->middleware('role:student').
 * Signed-in users of another role are sent to their own portal; suspended
 * or not-yet-activated accounts are logged out.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Your account is not active. Please contact the LI office.']);
        }

        if ($user->role !== UserRole::from($role)) {
            return redirect()->route($user->role->portal().'.dashboard');
        }

        return $next($request);
    }
}
