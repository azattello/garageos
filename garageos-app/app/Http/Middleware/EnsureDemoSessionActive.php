<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureDemoSessionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $expiresAt = $request->user()?->organization?->demo_expires_at;

        if ($expiresAt && $expiresAt->isPast()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('demo.expired');
        }

        return $next($request);
    }
}
