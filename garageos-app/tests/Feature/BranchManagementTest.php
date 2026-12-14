<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Car;
use App\Models\Client;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_owner_can_create_and_switch_branches_but_cannot_access_another_tenant_branch(): void
    {
        [$organization, $owner] = $this->createOwnerOrganization('business');
        $otherOrganization = Organization::create(['name' => 'Other Garage', 'slug' => 'other-garage']);
        $otherBranch = $otherOrganization->branches()->where('is_default', true)->firstOrFail();

        $this->actingAs($owner)->post('/branches', ['name' => 'Южный филиал'])
            ->assertRedirect();
        $branch = $organization->branches()->where('name', 'Южный филиал')->firstOrFail();

        $this->post("/branches/{$otherBranch->id}/active")->assertNotFound();
        $this->post("/branches/{$branch->id}/active")
            ->assertRedirect()
            ->assertSessionHas('active_branch_id', $branch->id);
        $this->get('/branches')->assertInertia(fn ($page) => $page->where('activeBranchId', $branch->id));
    }

    public function test_start_plan_does_not_expose_branch_management(): void
    {
        [, $owner] = $this->createOwnerOrganization('start');

        $this->actingAs($owner)->get('/branches')
            ->assertRedirect('/subscription')
            ->assertSessionHas('feature_unavailable', 'branches');
    }

    public function test_order_details_follow_the_active_branch(): void
    {
        [$organization, $owner] = $this->createOwnerOrganization('business');
        $branch = $organization->branches()->create(['name' => 'Западный филиал', 'active' => true, 'is_default' => false]);
        $client = Client::create(['organization_id' => $organization->id, 'name' => 'Клиент', 'phone' => '+77000000000']);
        $car = Car::create(['organization_id' => $organization->id, 'client_id' => $client->id, 'make' => 'Toyota', 'model' => 'Camry']);
        $status = OrderStatus::create(['organization_id' => $organization->id, 'slug' => 'new', 'name' => 'Новый', 'sort_order' => 1]);
        $order = Order::create([
            'organization_id' => $organization->id,
            'branch_id' => $branch->id,
            'number' => 'ЗН-00001',
            'client_id' => $client->id,
            'car_id' => $car->id,
            'status_id' => $status->id,
            'opened_at' => now(),
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)->get("/orders/{$order->id}")->assertNotFound();
        $this->post("/branches/{$branch->id}/active")->assertRedirect();
        $this->get("/orders/{$order->id}")->assertOk();
    }

    private function createOwnerOrganization(string $plan): array
    {
        $organization = Organization::create(['name' => 'Garage', 'slug' => 'garage-'.$plan]);
        Subscription::create([
            'organization_id' => $organization->id,
            'plan' => $plan,
            'status' => 'trialing',
            'max_users' => 0,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $owner = User::factory()->create(['organization_id' => $organization->id, 'role' => 'owner']);

        return [$organization, $owner];
    }
}
