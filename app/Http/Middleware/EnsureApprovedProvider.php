<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedProvider
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $freshUser = $user?->fresh();

        if ($freshUser?->role === 'provider' && ! $freshUser->hasApprovedProviderAccess()) {
            return response()->json([
                'message' => 'An active, Admin-approved Provider account is required.',
            ], 403);
        }

        return $next($request);
    }
}
