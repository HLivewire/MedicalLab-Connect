<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isAccountApproved()) {
            // Allow expired-licence Lab Specialists to access only the licence renewal page
            if ($request->routeIs('professional.licenses') && $user->hasExpiredLicense()) {
                return $next($request);
            }

            $message = $user->hasExpiredLicense()
                ? 'Your practising licence has expired. Please upload a renewed licence to regain access to all features.'
                : 'Your uploaded documents are still under review. Your dashboard will unlock automatically once approved.';

            return redirect()
                ->route($user->role->dashboardRoute())
                ->with('info', $message);
        }

        return $next($request);
    }
}
