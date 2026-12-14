<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlanCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_change_new_plan_price_without_repricing_existing_subscriptions(): void
    {
        $organization = Organization::create(['name' => 'Garage', 'slug' => 'garage']);
        $subscription = Subscription::create([
            'organization_id' => $organization->id,
            'plan' => 'start',
            'status' => 'active',
            'max_users' => 0,
            'price_amount' => 39900,
            'price_currency' => 'KZT',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);
        $plan = Plan::where('key', 'start')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.plans.update', $plan), [
            'name' => 'Start',
            'price' => 15990,
            'max_users' => null,
            'max_branches' => 0,
            'features' => $plan->features,
            'active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('plans', ['id' => $plan->id, 'price' => 15990, 'max_users' => null]);
        $this->assertSame(39900, $subscription->refresh()->price_amount);
    }

    public function test_platform_admin_cannot_deactivate_a_plan_with_current_subscriptions(): void
    {
        $organization = Organization::create(['name' => 'Garage', 'slug' => 'garage']);
        Subscription::create([
            'organization_id' => $organization->id,
            'plan' => 'start',
            'status' => 'trialing',
            'max_users' => 0,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);
        $plan = Plan::where('key', 'start')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.plans.update', $plan), [
            'name' => 'Start',
            'price' => $plan->price,
            'max_users' => null,
            'max_branches' => 0,
            'features' => $plan->features,
            'active' => false,
        ])->assertSessionHasErrors('active');

        $this->assertTrue($plan->refresh()->active);
    }

    public function test_business_plan_cannot_drop_features_included_in_start(): void
    {
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);
        $start = Plan::where('key', 'start')->firstOrFail();
        $business = Plan::where('key', 'business')->firstOrFail();
        $businessFeatures = array_values(array_diff($business->features, [$start->features[0]]));

        $this->actingAs($admin)->put(route('admin.plans.update', $business), [
            'name' => $business->name,
            'price' => $business->price,
            'max_users' => $business->max_users,
            'max_branches' => $business->max_branches,
            'features' => $businessFeatures,
            'active' => $business->active,
        ])->assertSessionHasErrors('features');

        $this->assertContains($start->features[0], $business->refresh()->features);
    }

    public function test_start_features_are_inherited_by_business_when_catalog_is_repaired(): void
    {
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);
        $start = Plan::where('key', 'start')->firstOrFail();
        $business = Plan::where('key', 'business')->firstOrFail();
        $startFeature = $start->features[0];
        $business->update(['features' => array_values(array_diff($business->features, [$startFeature]))]);

        $this->actingAs($admin)->put(route('admin.plans.update', $start), [
            'name' => $start->name,
            'price' => $start->price,
            'max_users' => $start->max_users,
            'max_branches' => $start->max_branches,
            'features' => $start->features,
            'active' => $start->active,
        ])->assertRedirect();

        $this->assertContains($startFeature, $business->refresh()->features);
    }
}
