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
            return redirect()
                ->route($user->role->dashboardRoute())
                ->with('info', 'Your uploaded documents are still under review. Your dashboard will unlock automatically once approved.');
        }

        return $next($request);
    }
}
