<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a record of who changed what, and of refused requests, in
 * storage/logs/security-*.log. It never records passwords or personal details,
 * except the email somebody tried to sign in with.
 */
class SecurityLog
{
    /** Values worth keeping, so a changed payment or role can be traced. */
    private const DETAILS = ['member_id', 'dues_id', 'amount', 'amount_paid', 'paid_on', 'year', 'role'];

    public function handle(Request $request, Closure $next): Response
    {
        // Read first: signing out would otherwise forget who it was.
        $before = $request->user('sanctum');
        $response = $next($request);

        $status = $response->getStatusCode();
        if ($request->isMethodSafe() && ! in_array($status, [401, 403, 429], true)) {
            return $response;
        }

        $user = $before ?? $request->user('sanctum');
        Log::channel('security')->log($status >= 400 ? 'warning' : 'info', $request->method().' /'.$request->path(), array_filter([
            'status' => $status,
            'user' => $user?->id,
            'church' => $user?->church_id,
            'ip' => $request->ip(),
            'email' => $request->is('api/login') && is_string($request->input('email')) ? mb_substr($request->input('email'), 0, 255) : null,
            'details' => array_filter($request->only(self::DETAILS), 'is_scalar'),
        ]));

        return $response;
    }
}
