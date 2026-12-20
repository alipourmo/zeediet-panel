<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        $clientOnly = $user
            && $user->hasRole('client')
            && ! $user->hasRole('admin')
            && ! $user->hasPermissionTo('dashboard.view');
        abort_unless($user && ! $clientOnly && $user->hasPermissionTo($permission), 403);

        return $next($request);
    }
}
