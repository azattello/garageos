<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'invite_url' => fn () => $request->session()->get('invite_url'),
            ],
            'auth' => [
                'user' => $user ? $user->only(['id', 'name', 'email', 'role', 'status', 'organization_id']) : null,
                'organization' => $user?->organization ? $user->organization->only(['id', 'name', 'slug', 'timezone', 'currency', 'demo_expires_at']) : null,
            ],
            'branches' => $request->attributes->get('branchOptions', []),
            'activeBranch' => $request->attributes->get('activeBranch')?->only(['id', 'name', 'is_default']),
        ];
    }
}
