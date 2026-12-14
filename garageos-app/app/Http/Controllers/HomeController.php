<?php

namespace App\Http\Controllers;

use App\Models\SaasSetting;
use App\Services\Billing\PlanCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request, PlanCatalog $plans): Response
    {
        $user = $request->user();
        $workspaceUrl = $user
            ? route($user->role === 'client' ? 'client-portal.index' : 'dashboard')
            : null;

        return Inertia::render('Landing/Index', [
            'plans' => array_values($plans->all()),
            'canonical' => url('/'),
            'workspaceUrl' => $workspaceUrl,
            'isDemo' => (bool) $user?->organization?->isDemo(),
            'contact' => SaasSetting::contacts(),
        ]);
    }
}