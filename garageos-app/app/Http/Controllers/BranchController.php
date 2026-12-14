<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Services\Billing\PlanCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['owner', 'manager'], true), 403);
        $subscription = $user->organization->subscription;
        $plan = $subscription ? app(PlanCatalog::class)->get($subscription->plan) : null;

        return Inertia::render('Branches/Index', [
            'branches' => $user->organization->branches()->orderByDesc('is_default')->orderBy('name')->get(),
            'activeBranchId' => (int) $request->attributes->get('activeBranch')->id,
            'canManage' => $user->role === 'owner',
            'unlimitedBranches' => in_array('branches', $plan['features'] ?? [], true)
                && ($plan['max_branches'] ?? null) === null,
        ]);
    }

    public function store(Request $request, PlanCatalog $plans): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'owner', 403);
        $organization = $user->organization;
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', Rule::unique('branches', 'name')->where('organization_id', $organization->id)],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($data, $organization, $plans, $request, $user): void {
            $subscription = $organization->subscription()->lockForUpdate()->firstOrFail();
            $plan = $plans->get($subscription->plan);
            abort_unless(in_array('branches', $plan['features'] ?? [], true), 403);
            $limit = $plan['max_branches'] ?? null;
            if ($limit !== null && $organization->branches()->count() >= $limit) {
                throw ValidationException::withMessages(['name' => 'Достигнут лимит филиалов по тарифу.']);
            }

            $branch = $organization->branches()->create([...$data, 'active' => true, 'is_default' => false]);
            ActivityLog::create([
                'organization_id' => $organization->id,
                'user_id' => $user->id,
                'action' => 'branch.created',
                'subject_type' => $branch->getMorphClass(),
                'subject_id' => $branch->id,
                'metadata' => ['name' => $branch->name],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Филиал создан.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'owner', 403);
        $branch = $user->organization->branches()->findOrFail($branch->id);
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                Rule::unique('branches', 'name')->where('organization_id', $user->organization_id)->ignore($branch->id),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $before = $branch->only(['name', 'address', 'phone']);
        $branch->update($data);
        $this->recordBranchUpdate($request, $branch, $before);

        return back()->with('success', 'Данные филиала обновлены.');
    }

    public function setStatus(Request $request, Branch $branch): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'owner', 403);
        $branch = $user->organization->branches()->findOrFail($branch->id);
        $data = $request->validate(['active' => ['required', 'boolean']]);
        if ($branch->is_default && ! $data['active']) {
            throw ValidationException::withMessages(['active' => 'Основной филиал нельзя отключить.']);
        }

        $branch->update(['active' => $data['active']]);
        if (! $branch->active && (int) $request->session()->get('active_branch_id') === $branch->id) {
            $defaultBranch = $user->organization->branches()->where('is_default', true)->firstOrFail();
            $request->session()->put('active_branch_id', $defaultBranch->id);
        }
        $this->recordBranchUpdate($request, $branch, ['active' => ! $branch->active]);

        return back()->with('success', $branch->active ? 'Филиал включён.' : 'Филиал отключён.');
    }

    public function setActive(Request $request, Branch $branch): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['owner', 'manager', 'mechanic'], true), 403);
        $branch = $user->organization->branches()->where('active', true)->findOrFail($branch->id);
        $request->session()->put('active_branch_id', $branch->id);

        return back();
    }

    private function recordBranchUpdate(Request $request, Branch $branch, array $before): void
    {
        ActivityLog::create([
            'organization_id' => $branch->organization_id,
            'user_id' => $request->user()->id,
            'action' => 'branch.updated',
            'subject_type' => $branch->getMorphClass(),
            'subject_id' => $branch->id,
            'metadata' => ['before' => $before, 'after' => $branch->only(['name', 'address', 'phone', 'active'])],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }
}
