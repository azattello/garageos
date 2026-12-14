<?php

namespace App\Services\Billing;

use App\Models\Plan;

class PlanCatalog
{
    private ?array $catalog = null;

    public function all(bool $includeInactive = false): array
    {
        $catalog = $this->catalog();

        if ($includeInactive) {
            return $catalog;
        }

        return array_filter($catalog, fn (array $plan): bool => $plan['active']);
    }

    public function get(string $plan): ?array
    {
        return $this->catalog()[$plan] ?? null;
    }

    public function includes(string $plan, string $feature): bool
    {
        return in_array($feature, $this->get($plan)['features'] ?? [], true);
    }

    private function catalog(): array
    {
        if ($this->catalog === null) {
            $this->catalog = Plan::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->mapWithKeys(fn (Plan $plan): array => [
                    $plan->key => [
                        'id' => $plan->id,
                        'key' => $plan->key,
                        'name' => $plan->name,
                        'price' => $plan->price,
                        'currency' => $plan->currency,
                        'max_users' => $plan->max_users,
                        'max_branches' => $plan->max_branches,
                        'features' => $plan->features ?? [],
                        'active' => $plan->active,
                    ],
                ])
                ->all();
        }

        return $this->catalog;
    }
}
