<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ResolveActiveBranch
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $organization = $user?->organization;

        if (! $organization) {
            return $next($request);
        }

        $defaultBranch = $organization->branches()->where('is_default', true)->first();
        if (! $defaultBranch) {
            throw new RuntimeException('Organization has no default branch. Run the branch migration before serving tenant routes.');
        }

        $branchesEnabled = $organization->subscription?->hasFeature('branches') ?? false;
        $activeBranch = $branchesEnabled
            ? $organization->branches()
                ->where('active', true)
                ->find($request->session()->get('active_branch_id'))
            : null;

        if (! $activeBranch) {
            $activeBranch = $defaultBranch;
            $request->session()->put('active_branch_id', $defaultBranch->id);
        }

        $request->attributes->set('activeBranch', $activeBranch);
        $request->attributes->set(
            'branchOptions',
            $branchesEnabled
                ? $organization->branches()->where('active', true)->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'is_default'])
                : collect(),
        );

        return $next($request);
    }
}
