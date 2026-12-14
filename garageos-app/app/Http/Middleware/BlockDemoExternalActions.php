<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockDemoExternalActions
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(
            $request->user()?->organization?->isDemo(),
            403,
            'Это действие отключено в демо-режиме.',
        );

        return $next($request);
    }
}
