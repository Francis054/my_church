<?php

namespace App\Http\Middleware;

use App\Enum\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: `role:treasurer`. An admin may always pass. */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->user()?->role;

        abort_unless($role === Role::ADMIN || in_array($role?->value, $roles, true), 403, 'Your role does not allow this.');

        return $next($request);
    }
}
