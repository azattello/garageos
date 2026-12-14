<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrganizationAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_create_organization_using_existing_setup_flow(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);

        $this->actingAs($admin)->post('/admin/organizations', [
            'name' => 'North Service',
            'owner_name' => 'Owner North',
            'owner_email' => 'north@example.test',
            'email' => 'office@example.test',
            'phone' => '+77010000000',
            'plan' => 'business',
            'trial_days' => 21,
            'status' => 'active',
        ])->assertRedirect();

        $organization = Organization::where('name', 'North Service')->firstOrFail();
        $owner = $organization->owner()->firstOrFail();
        $subscription = $organization->subscription()->firstOrFail();
        $this->assertSame('north@example.test', $owner->email);
        $this->assertSame('business', $subscription->plan);
        $this->assertSame(0, $subscription->max_users);
        $this->assertSame(19900, $subscription->price_amount);
        $this->assertSame('trialing', $subscription->status);
        $this->assertTrue($subscription->trial_ends_at->isFuture());
        $this->assertSame(8, $organization->serviceCategories()->count());
        $this->assertDatabaseHas('activity_logs', ['organization_id' => $organization->id, 'user_id' => $admin->id, 'action' => 'organization.created_by_platform_admin']);
        Notification::assertSentTo($owner, ResetPassword::class);
    }

    public function test_organization_directory_is_paginated_and_filterable(): void
    {
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);
        $active = Organization::create(['name' => 'Active North', 'slug' => 'active-north', 'status' => 'active']);
        $blocked = Organization::create(['name' => 'Blocked South', 'slug' => 'blocked-south', 'status' => 'blocked']);
        Subscription::create(['organization_id' => $active->id, 'plan' => 'start', 'status' => 'trialing', 'max_users' => 3]);
        Subscription::create(['organization_id' => $blocked->id, 'plan' => 'business', 'status' => 'active', 'max_users' => 10]);

        $this->actingAs($admin)->get('/admin/organizations?status=active&plan=start')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Organizations/Index')
                ->where('organizations.total', 1)
                ->where('organizations.data.0.name', 'Active North')
                ->where('organizations.data.0.counts.users', 0));
    }

    public function test_zero_trial_days_creates_an_inactive_until_paid_subscription(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['organization_id' => null, 'role' => 'platform_admin']);

        $this->actingAs($admin)->post('/admin/organizations', [
            'name' => 'Prepaid Service',
            'owner_name' => 'Prepaid Owner',
            'owner_email' => 'prepaid@example.test',
            'plan' => 'start',
            'trial_days' => 0,
            'status' => 'active',
        ])->assertRedirect();

        $organization = Organization::where('name', 'Prepaid Service')->firstOrFail();
        $subscription = $organization->subscription()->firstOrFail();
        $this->assertSame('pending_payment', $subscription->status);
        $this->assertNull($subscription->trial_ends_at);
        $this->assertNull($subscription->starts_at);

        $owner = $organization->owner()->firstOrFail();
        $this->actingAs($owner)->get('/clients')->assertRedirect('/subscription');
        $this->actingAs($owner)->get('/subscription')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Subscription/Unavailable')
                ->where('paymentRequired', 'Тариф назначен. Доступ откроется после регистрации и подтверждения оплаты администратором.'));

        $staff = User::factory()->create(['organization_id' => $organization->id, 'role' => 'mechanic']);
        $this->actingAs($staff)->get('/clients')->assertRedirect('/subscription');
        $this->actingAs($staff)->get('/subscription')->assertOk();
    }

    public function test_tenant_owner_cannot_create_platform_organization(): void
    {
        $organization = Organization::create(['name' => 'Tenant', 'slug' => 'tenant-org-admin']);
        $owner = User::factory()->create(['organization_id' => $organization->id, 'role' => 'owner']);

        $this->actingAs($owner)->get('/admin/organizations')->assertForbidden();
        $this->actingAs($owner)->post('/admin/organizations', [])->assertForbidden();
    }
}