<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || $user->is_active === false || ! $user->hasPermission($permission)) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
