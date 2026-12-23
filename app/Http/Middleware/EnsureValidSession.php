<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && $request->hasSession()) {
            $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
            $lastActivity = $request->session()->get('last_activity_at');

            if ($lastActivity !== null && (now()->timestamp - (int) $lastActivity) > $lifetimeSeconds) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('home')
                    ->with('open_signin_drawer', true)
                    ->withErrors(['email' => 'Your session expired due to inactivity. Please sign in again.']);
            }

            $request->session()->put('last_activity_at', now()->timestamp);
        }

        return $next($request);
    }
}
