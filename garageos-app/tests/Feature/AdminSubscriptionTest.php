<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Organization;
use App\Models\SaasPayment;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\PlanCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_extend_suspend_reactivate_and_cancel_subscription(): void
    {
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);
        $organization = Organization::create(['name' => 'Lifecycle Garage', 'slug' => 'lifecycle-garage']);
        $owner = User::factory()->create(['organization_id' => $organization->id, 'role' => 'owner']);
        $subscription = Subscription::create(['organization_id' => $organization->id, 'plan' => 'start', 'status' => 'active', 'starts_at' => now()->subMonth(), 'ends_at' => now()->addDays(10), 'max_users' => 3]);
        $originalEnd = $subscription->ends_at->copy();
        $startPlan = app(PlanCatalog::class)->get('start');
        $payment = SaasPayment::create([
            'organization_id' => $organization->id,
            'subscription_id' => $subscription->id,
            'plan' => 'start',
            'amount' => $startPlan['price'],
            'currency' => $startPlan['currency'],
            'status' => 'paid',
            'reference' => 'LIFECYCLE-RENEWAL-001',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", ['action' => 'extend'])
            ->assertSessionHasErrors('payment_reference');
        $this->assertEquals($originalEnd->toDateTimeString(), $subscription->fresh()->ends_at->toDateTimeString());

        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", [
            'action' => 'extend',
            'payment_reference' => 'LIFECYCLE-RENEWAL-001',
        ])->assertRedirect();
        $this->assertTrue($subscription->fresh()->ends_at->greaterThan($originalEnd));
        $this->assertNotNull($payment->fresh()->applied_at);

        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", ['action' => 'suspend'])->assertRedirect();
        $this->assertSame('suspended', $subscription->fresh()->status);
        $this->actingAs($owner)->get('/clients')->assertRedirect('/subscription');

        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", ['action' => 'reactivate'])->assertRedirect();
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertTrue($subscription->fresh()->ends_at->isFuture());

        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", ['action' => 'cancel'])->assertRedirect();
        $this->assertSame('cancelled', $subscription->fresh()->status);
        $this->assertSame(4, ActivityLog::where('organization_id', $organization->id)->where('action', 'like', 'subscription.admin_%')->count());
    }

    public function test_plan_change_requires_a_paid_payment_for_same_organization_and_plan(): void
    {
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);
        $organization = Organization::create(['name' => 'Plan Garage', 'slug' => 'plan-garage']);
        $subscription = Subscription::create(['organization_id' => $organization->id, 'plan' => 'start', 'status' => 'active', 'ends_at' => now()->addMonth(), 'max_users' => 3]);
        SaasPayment::create(['organization_id' => $organization->id, 'subscription_id' => $subscription->id, 'plan' => 'business', 'amount' => 19900, 'status' => 'paid', 'reference' => 'PLAN-BUSINESS-REF', 'paid_at' => now()]);

        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", [
            'action' => 'change_plan', 'plan' => 'business', 'payment_reference' => 'PLAN-BUSINESS-REF',
        ])->assertRedirect();
        $this->assertSame('business', $subscription->fresh()->plan);
        $this->assertSame(0, $subscription->fresh()->max_users);
        $this->assertSame(app(PlanCatalog::class)->get('business')['price'], $subscription->fresh()->price_amount);
        $this->assertNotNull(SaasPayment::where('reference', 'PLAN-BUSINESS-REF')->firstOrFail()->applied_at);

        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", [
            'action' => 'change_plan', 'plan' => 'business', 'payment_reference' => 'PLAN-BUSINESS-REF',
        ])->assertSessionHasErrors('payment_reference');
        $this->assertSame('business', $subscription->fresh()->plan);
    }

    public function test_manual_activation_requires_confirmed_payment_reference(): void
    {
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);
        $organization = Organization::create(['name' => 'Activation Garage', 'slug' => 'activation-garage']);
        $subscription = Subscription::create(['organization_id' => $organization->id, 'plan' => 'start', 'status' => 'trialing', 'max_users' => 3]);

        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", [
            'action' => 'activate',
        ])->assertSessionHasErrors('payment_reference');

        $plan = app(PlanCatalog::class)->get('start');
        SaasPayment::create(['organization_id' => $organization->id, 'subscription_id' => $subscription->id, 'plan' => 'start', 'amount' => $plan['price'], 'currency' => $plan['currency'], 'status' => 'paid', 'reference' => 'ACTIVATION-PAID-001', 'paid_at' => now()]);
        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", [
            'action' => 'activate', 'payment_reference' => 'ACTIVATION-PAID-001',
        ])->assertRedirect();

        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertTrue($subscription->fresh()->ends_at->isFuture());
        $this->assertNotNull(SaasPayment::where('reference', 'ACTIVATION-PAID-001')->firstOrFail()->applied_at);
    }

    public function test_payment_must_match_subscription_and_current_plan_price_and_refund_closes_access(): void
    {
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);
        $organization = Organization::create(['name' => 'Refund Garage', 'slug' => 'refund-garage']);
        $owner = User::factory()->create(['organization_id' => $organization->id, 'role' => 'owner']);
        $subscription = Subscription::create(['organization_id' => $organization->id, 'plan' => 'start', 'status' => 'pending_payment', 'max_users' => 0]);

        SaasPayment::create([
            'organization_id' => $organization->id,
            'subscription_id' => $subscription->id,
            'plan' => 'start',
            'amount' => 1,
            'status' => 'paid',
            'reference' => 'REFUND-WRONG-AMOUNT',
            'paid_at' => now(),
        ]);
        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", [
            'action' => 'activate',
            'payment_reference' => 'REFUND-WRONG-AMOUNT',
        ])->assertSessionHasErrors('payment_reference');
        $this->assertSame('pending_payment', $subscription->fresh()->status);

        $plan = app(PlanCatalog::class)->get('start');
        $payment = SaasPayment::create([
            'organization_id' => $organization->id,
            'subscription_id' => $subscription->id,
            'plan' => 'start',
            'amount' => $plan['price'],
            'currency' => $plan['currency'],
            'status' => 'paid',
            'reference' => 'REFUND-VALID-001',
            'paid_at' => now(),
        ]);
        $this->actingAs($admin)->post("/admin/subscriptions/{$subscription->id}/action", [
            'action' => 'activate',
            'payment_reference' => 'REFUND-VALID-001',
        ])->assertRedirect();
        $this->assertSame('active', $subscription->fresh()->status);

        $this->actingAs($admin)->post("/admin/payments/{$payment->id}/status", ['status' => 'refunded'])->assertRedirect();
        $this->assertSame('suspended', $subscription->fresh()->status);
        $this->actingAs($owner)->get('/clients')->assertRedirect('/subscription');
    }

    public function test_tenant_user_cannot_manage_a_subscription(): void
    {
        $organization = Organization::create(['name' => 'Tenant Garage', 'slug' => 'tenant-subscription']);
        $owner = User::factory()->create(['organization_id' => $organization->id, 'role' => 'owner']);
        $subscription = Subscription::create(['organization_id' => $organization->id, 'plan' => 'start', 'status' => 'trialing', 'max_users' => 3]);

        $this->actingAs($owner)->post("/admin/subscriptions/{$subscription->id}/action", ['action' => 'cancel'])->assertForbidden();
    }
}