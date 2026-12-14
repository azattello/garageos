<?php

namespace App\Http\Controllers;

use App\Services\Demo\DemoWorkspaceProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DemoSessionController extends Controller
{
    public function store(Request $request, DemoWorkspaceProvisioner $provisioner): RedirectResponse
    {
        if ($request->user()) {
            return to_route('dashboard');
        }

        $demoUser = $provisioner->create();
        Auth::login($demoUser);
        $request->session()->regenerate();

        return to_route('dashboard')->with('success', 'Демо-доступ открыт на 1 час. Используются только демонстрационные данные.');
    }

    public function expired(): Response
    {
        return Inertia::render('Demo/Expired');
    }
}
