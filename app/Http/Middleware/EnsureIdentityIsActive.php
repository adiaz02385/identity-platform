<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureIdentityIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = (string) config('oidc.auth.guard', 'identity');
        $user = Auth::guard($guard)->user();

        if ($user && ! $user->is_active) {
            Auth::guard($guard)->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
