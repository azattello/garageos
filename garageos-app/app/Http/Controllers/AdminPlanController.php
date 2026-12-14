<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionChangeRequest;
use App\Services\Billing\PlanCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminPlanController extends Controller
{
    private const FEATURE_NAMES = [
        'clients' => 'Клиенты',
        'cars' => 'Автомобили',
        'appointments' => 'Записи и календарь',
        'orders' => 'Заказ-наряды',
        'kanban' => 'Kanban доска',
        'services' => 'Справочник услуг',
        'employees' => 'Управление сотрудниками',
        'vehicle_history' => 'История автомобиля',
        'photos' => 'Фотографии заказов',
        'payments' => 'Платежи и баланс заказа',
        'debt_control' => 'Контроль задолженности',
        'basic_analytics' => 'Базовая аналитика',
        'notifications' => 'Уведомления',
        'public_order' => 'Публичная страница заказа',
        'inventory' => 'Склад и запчасти',
        'expenses' => 'Расходы СТО',
        'advanced_analytics' => 'Расширенная аналитика',
        'financial_reports' => 'Финансовые отчёты',
        'employee_workload' => 'Загрузка сотрудников',
        'branches' => 'Филиалы',
    ];

    public function index(PlanCatalog $plans): Response
    {
        return Inertia::render('Admin/Plans/Index', [
            'plans' => array_values($plans->all(true)),
            'featureNames' => self::FEATURE_NAMES,
        ]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'max_users' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_branches' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'features' => ['present', 'array'],
            'features.*' => ['string', Rule::in(array_keys(self::FEATURE_NAMES))],
            'active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $plan, $data): void {
            $lockedPlans = Plan::query()
                ->whereIn('key', ['start', 'business'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('key');
            $lockedPlan = $lockedPlans->get($plan->key)
                ?? Plan::query()->lockForUpdate()->findOrFail($plan->id);
            $startPlan = $lockedPlans->get('start');
            $businessPlan = $lockedPlans->get('business');

            if ($lockedPlan->key === 'business' && $startPlan) {
                $missingStartFeatures = array_diff($startPlan->features ?? [], $data['features']);
                if ($missingStartFeatures !== []) {
                    throw ValidationException::withMessages([
                        'features' => 'Тариф Business должен включать все возможности тарифа Start.',
                    ]);
                }
            }

            if (! $data['active'] && $lockedPlan->active
                && ! Plan::query()->where('active', true)->where('id', '!=', $lockedPlan->id)->exists()) {
                throw ValidationException::withMessages(['active' => 'Нельзя отключить последний активный тариф.']);
            }
            if (! $data['active'] && $lockedPlan->active) {
                $hasCurrentSubscriptions = Subscription::query()
                    ->where('plan', $lockedPlan->key)
                    ->whereIn('status', ['trialing', 'pending_payment', 'active'])
                    ->exists();
                $hasPendingRequests = SubscriptionChangeRequest::query()
                    ->where('requested_plan', $lockedPlan->key)
                    ->where('status', 'pending')
                    ->exists();
                if ($hasCurrentSubscriptions || $hasPendingRequests) {
                    throw ValidationException::withMessages([
                        'active' => 'Сначала переведите текущие подписки и рассмотрите ожидающие заявки на этот тариф.',
                    ]);
                }
            }
            if (! in_array('branches', $data['features'], true)
                && in_array('branches', $lockedPlan->features ?? [], true)
                && Subscription::query()
                    ->where('plan', $lockedPlan->key)
                    ->whereIn('status', ['trialing', 'pending_payment', 'active'])
                    ->whereHas('organization.branches', fn ($query) => $query->where('is_default', false))
                    ->exists()) {
                throw ValidationException::withMessages([
                    'features' => 'Нельзя убрать филиалы из тарифа, пока организации используют дополнительные филиалы.',
                ]);
            }

            $before = $lockedPlan->only(['name', 'price', 'max_users', 'max_branches', 'features', 'active']);
            $lockedPlan->update([
                ...$data,
                'features' => array_values(array_unique($data['features'])),
            ]);

            if ($lockedPlan->key === 'start' && $businessPlan) {
                $businessBefore = $businessPlan->features ?? [];
                $businessFeatures = array_values(array_unique([
                    ...$businessBefore,
                    ...($lockedPlan->features ?? []),
                ]));

                if ($businessFeatures !== $businessBefore) {
                    $businessPlan->update(['features' => $businessFeatures]);
                    ActivityLog::create([
                        'organization_id' => null,
                        'user_id' => $request->user()->id,
                        'action' => 'plan.catalog_updated',
                        'subject_type' => $businessPlan->getMorphClass(),
                        'subject_id' => $businessPlan->id,
                        'metadata' => [
                            'reason' => 'start_features_inherited',
                            'before' => ['features' => $businessBefore],
                            'after' => ['features' => $businessFeatures],
                        ],
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'created_at' => now(),
                    ]);
                }
            }

            ActivityLog::create([
                'organization_id' => null,
                'user_id' => $request->user()->id,
                'action' => 'plan.catalog_updated',
                'subject_type' => $lockedPlan->getMorphClass(),
                'subject_id' => $lockedPlan->id,
                'metadata' => [
                    'before' => $before,
                    'after' => $lockedPlan->only(['name', 'price', 'max_users', 'max_branches', 'features', 'active']),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Тариф обновлён. Новые цены применяются к новым подпискам; действующие организации сохраняют цену.');
    }
}