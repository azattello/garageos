<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_public_landing_with_current_plan_catalog(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Index')
                ->where('plans.0.name', 'Start')
                ->where('plans.0.price', 14990)
                ->where('plans.0.max_users', null)
                ->where('plans.0.max_branches', 0)
                ->where('plans.1.name', 'Business')
                ->where('plans.1.price', 19900)
                ->where('plans.1.max_users', null)
                ->where('plans.1.max_branches', null)
                ->where('workspaceUrl', null));
    }

    public function test_public_root_remains_landing_for_authenticated_owner_and_dashboard_has_its_own_route(): void
    {
        $organization = Organization::create(['name' => 'Garage A', 'slug' => 'garage-a']);
        $organization->subscription()->create([
            'plan' => 'start',
            'status' => 'trialing',
            'max_users' => 0,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $owner = User::factory()->create(['organization_id' => $organization->id, 'role' => 'owner']);

        $this->actingAs($owner)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Landing/Index')
                ->where('workspaceUrl', route('dashboard')));

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Dashboard'));
    }
}