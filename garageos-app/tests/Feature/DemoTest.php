<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\OrderPhoto;
use App\Models\Organization;
use App\Models\PublicOrderToken;
use App\Models\User;
use App\Services\Demo\DemoWorkspaceProvisioner;
use App\Services\Demo\PurgeExpiredDemoWorkspaces;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_page_is_public_and_exposes_read_only_summary(): void
    {
        $this->seed(DemoSeeder::class);

        $response = $this->get('/demo');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Demo/Index')
            ->where('organization.name', 'AutoService Demo')
            ->where('metrics.clients', 50)
            ->where('metrics.orders', 30)
            ->has('orders', 8)
            ->missing('orders.0.internal_comment')
            ->missing('orders.0.created_by'));
    }

    public function test_demo_preview_without_seed_data_shows_the_empty_state_without_mutating_database(): void
    {
        $this->get('/demo')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Demo/Index')
                ->where('metrics.clients', 0)
                ->where('metrics.orders', 0)
                ->has('orders', 0));
        $this->assertDatabaseCount('organizations', 0);
    }

    public function test_starting_demo_logs_into_a_business_workspace_that_expires_after_one_hour(): void
    {
        $response = $this->post(route('demo.start'));
        $user = User::query()->where('role', 'owner')->firstOrFail();
        $organization = $user->organization;
        $subscription = $organization->subscription;

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($organization->isDemo());
        $this->assertEquals('business', $subscription->plan);
        $this->assertEquals('active', $subscription->status);
        $this->assertEquals(0, $subscription->max_users);
        $this->assertEquals(19900, $subscription->price_amount);
        $this->assertTrue($subscription->hasFeature('financial_reports'));
        $this->assertTrue($organization->demo_expires_at->isFuture());
        $this->assertLessThanOrEqual(2, abs($organization->demo_expires_at->diffInSeconds(now()->addHour())));
        $this->assertStringEndsWith('@demo.invalid', $user->email);
        $this->get('/dashboard')->assertInertia(fn ($page) => $page->has('auth.organization.demo_expires_at'));
    }

    public function test_each_demo_gets_a_different_organization_and_separate_records(): void
    {
        $provisioner = app(DemoWorkspaceProvisioner::class);
        $firstUser = $provisioner->create();
        $secondUser = $provisioner->create();

        $this->assertNotSame($firstUser->organization_id, $secondUser->organization_id);
        $this->assertSame(50, Client::query()->where('organization_id', $firstUser->organization_id)->count());
        $this->assertSame(50, Client::query()->where('organization_id', $secondUser->organization_id)->count());
        $this->assertNotSame(
            Client::query()->where('organization_id', $firstUser->organization_id)->value('id'),
            Client::query()->where('organization_id', $secondUser->organization_id)->value('id'),
        );
    }

    public function test_expired_demo_sessions_are_logged_out_before_accessing_app_pages(): void
    {
        $this->post(route('demo.start'));
        $user = $this->app['auth']->user();
        $user->organization->update(['demo_expires_at' => now()->subSecond()]);

        $this->get('/clients')->assertRedirect(route('demo.expired'));
        $this->assertGuest();
    }

    public function test_demo_cannot_send_portal_reset_emails_or_create_public_order_links(): void
    {
        $this->post(route('demo.start'));
        $user = $this->app['auth']->user();
        $client = Client::query()->where('organization_id', $user->organization_id)->firstOrFail();
        $order = $user->organization->orders()->firstOrFail();

        $this->post(route('clients.portal-access', $client))->assertForbidden();
        $this->post(route('orders.public-link.store', $order))->assertForbidden();
        $this->assertSame(0, PublicOrderToken::query()->where('organization_id', $user->organization_id)->count());
    }

    public function test_demo_visitor_can_leave_the_demo_to_register(): void
    {
        $this->post(route('demo.start'));
        $this->get('/')->assertInertia(fn ($page) => $page->where('isDemo', true));
        $this->get('/subscription')->assertInertia(fn ($page) => $page->where('isDemo', true)->where('canManageSubscription', false));

        $this->post(route('demo.register'))->assertRedirect(route('register'));
        $this->assertGuest();
        $this->get(route('register'))->assertOk();
    }

    public function test_demo_register_does_not_log_out_a_real_user(): void
    {
        $organization = Organization::create(['name' => 'Real', 'slug' => 'real-garage']);
        $owner = User::factory()->create(['organization_id' => $organization->id, 'role' => 'owner']);

        $this->actingAs($owner)->post(route('demo.register'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_expired_demo_workspaces_and_their_accounts_are_purged(): void
    {
        Storage::fake('local');
        $user = app(DemoWorkspaceProvisioner::class)->create();
        $organizationId = $user->organization_id;
        $userId = $user->id;
        $order = $user->organization->orders()->firstOrFail();
        $photoPath = "organizations/{$organizationId}/orders/{$order->id}/demo-photo.jpg";
        Storage::disk('local')->put($photoPath, 'demo-only');
        OrderPhoto::create([
            'organization_id' => $organizationId,
            'order_id' => $order->id,
            'path' => $photoPath,
            'storage_disk' => 'local',
            'uploaded_by' => $userId,
        ]);
        $user->organization->update(['demo_expires_at' => now()->subSecond()]);

        $this->assertSame(1, app(PurgeExpiredDemoWorkspaces::class)->handle());
        $this->assertDatabaseMissing('organizations', ['id' => $organizationId]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
        Storage::disk('local')->assertMissing($photoPath);
    }

    public function test_demo_cannot_read_another_organizations_client(): void
    {
        $this->post(route('demo.start'));
        $user = $this->app['auth']->user();
        $otherOrganization = Organization::create([
            'name' => 'Other organization',
            'slug' => 'other-'.uniqid(),
            'status' => 'active',
        ]);
        $client = Client::create([
            'organization_id' => $otherOrganization->id,
            'name' => 'Private customer',
            'phone' => '+7 700 000 00 01',
            'status' => 'active',
        ]);

        $this->assertNotSame($client->organization_id, $user->organization_id);
        $this->get(route('clients.show', $client))->assertNotFound();
    }
}
