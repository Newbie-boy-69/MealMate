<?php

namespace App\Http\Middleware;

use App\Support\SystemSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceConfiguredSessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            $settings = SystemSettings::all();
            $timezone = $settings['application_timezone'] ?? 'UTC';
            config(['app.timezone' => $timezone]);
            date_default_timezone_set($timezone);

            $now = now()->timestamp;
            $timeoutSeconds = (int) $settings['session_timeout_minutes'] * 60;
            $lastActivity = (int) $request->session()->get('_mealmate_last_activity', $now);

            if ($timeoutSeconds > 0 && ($now - $lastActivity) >= $timeoutSeconds) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return response()->json(['message' => 'Your session expired. Please log in again.'], 401);
            }

            $request->session()->put('_mealmate_last_activity', $now);
        }

        return $next($request);
    }
}
