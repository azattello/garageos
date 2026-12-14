<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Organization;
use App\Models\SaasPayment;
use App\Models\Subscription;
use App\Models\SubscriptionChangeRequest;
use App\Services\Billing\PlanCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminSubscriptionController extends Controller
{
	public function index(Request $request, PlanCatalog $plans): Response
	{
		$filters = $request->validate([
			'search' => ['nullable', 'string', 'max:120'],
			'status' => ['nullable', Rule::in(['trialing', 'pending_payment', 'active', 'expired', 'suspended', 'cancelled'])],
			'plan' => ['nullable', 'string', Rule::in(array_keys($plans->all()))],
			'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
		]);
		$query = Subscription::query()->with('organization:id,name,status')->addSelect([
			'last_payment_amount' => SaasPayment::query()
				->select('amount')
				->whereColumn('subscription_id', 'subscriptions.id')
				->orderByDesc('created_at')->orderByDesc('id')->limit(1),
			'last_payment_status' => SaasPayment::query()
				->select('status')
				->whereColumn('subscription_id', 'subscriptions.id')
				->orderByDesc('created_at')->orderByDesc('id')->limit(1),
			'last_payment_paid_at' => SaasPayment::query()
				->select('paid_at')
				->whereColumn('subscription_id', 'subscriptions.id')
				->orderByDesc('created_at')->orderByDesc('id')->limit(1),
			'last_payment_applied_at' => SaasPayment::query()
				->select('applied_at')
				->whereColumn('subscription_id', 'subscriptions.id')
				->orderByDesc('created_at')->orderByDesc('id')->limit(1),
			'total_paid' => SaasPayment::query()
				->selectRaw('COALESCE(SUM(amount), 0)')
				->whereColumn('subscription_id', 'subscriptions.id')
				->where('status', 'paid'),
		]);
		$query->when($filters['status'] ?? null, fn (Builder $builder, string $status) => $builder->where('status', $status));
		$query->when($filters['plan'] ?? null, fn (Builder $builder, string $plan) => $builder->where('plan', $plan));
		$query->when($filters['organization_id'] ?? null, fn (Builder $builder, int $organizationId) => $builder->where('organization_id', $organizationId));
		$query->when($filters['search'] ?? null, fn (Builder $builder, string $search) => $builder->whereHas('organization', fn (Builder $organization) => $organization->where('name', 'like', '%'.$search.'%')));

		return Inertia::render('Admin/Subscriptions/Index', [
			'subscriptions' => $query->latest('updated_at')->paginate(25)->withQueryString()->through(fn (Subscription $subscription) => [
				'id' => $subscription->id,
				'organization' => $subscription->organization?->name ?? '—',
				'organization_id' => $subscription->organization_id,
				'organization_status' => $subscription->organization?->status,
				'plan' => $subscription->plan,
				'plan_name' => $plans->get($subscription->plan)['name'] ?? $subscription->plan,
				'amount' => $subscription->price_amount ?? ($plans->get($subscription->plan)['price'] ?? 0),
				'currency' => $subscription->price_currency ?? ($plans->get($subscription->plan)['currency'] ?? 'KZT'),
				'total_paid' => (int) $subscription->getAttribute('total_paid'),
				'last_payment_amount' => $subscription->getAttribute('last_payment_amount') === null ? null : (int) $subscription->getAttribute('last_payment_amount'),
				'last_payment_status' => $subscription->getAttribute('last_payment_status'),
				'last_payment_paid_at' => $subscription->getAttribute('last_payment_paid_at'),
				'last_payment_applied_at' => $subscription->getAttribute('last_payment_applied_at'),
				'status' => $subscription->status,
				'starts_at' => $subscription->starts_at?->toIso8601String(),
				'ends_at' => $subscription->ends_at?->toIso8601String(),
				'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
				'max_users' => $plans->get($subscription->plan)
					? $plans->get($subscription->plan)['max_users']
					: $subscription->max_users,
			]),
			'filters' => $filters,
			'plans' => array_values($plans->all()),
			'organizations' => Organization::query()->orderBy('name')->get(['id', 'name']),
			'pendingRequests' => SubscriptionChangeRequest::query()->where('status', 'pending')
				->with(['organization:id,name', 'requester:id,name,email'])
				->oldest('requested_at')->paginate(15, ['*'], 'requests_page')->withQueryString()
				->through(fn (SubscriptionChangeRequest $change) => [
					'id' => $change->id,
					'organization' => $change->organization?->name,
					'requester' => $change->requester?->name,
					'current_plan' => $plans->get($change->current_plan)['name'] ?? $change->current_plan,
					'requested_plan' => $plans->get($change->requested_plan)['name'] ?? $change->requested_plan,
					'amount' => (int) $change->quoted_amount,
					'currency' => $change->currency,
					'requested_at' => $change->requested_at?->toIso8601String(),
				]),
		]);
	}

	public function action(Request $request, Subscription $subscription, PlanCatalog $plans): RedirectResponse
	{
		$data = $request->validate([
			'action' => ['required', Rule::in(['activate', 'extend', 'suspend', 'reactivate', 'cancel', 'change_plan'])],
			'plan' => [Rule::requiredIf(fn () => $request->input('action') === 'change_plan'), 'nullable', 'string', Rule::in(array_keys($plans->all()))],
			'payment_reference' => [Rule::requiredIf(fn () => in_array($request->input('action'), ['activate', 'extend', 'change_plan'], true)), 'nullable', 'string', 'max:255'],
			'note' => ['nullable', 'string', 'max:1000'],
		]);

		DB::transaction(function () use ($request, $subscription, $plans, $data): void {
			$locked = Subscription::query()->with('organization')->lockForUpdate()->findOrFail($subscription->id);
			$organization = $locked->organization;
			$before = ['status' => $locked->status, 'plan' => $locked->plan, 'ends_at' => $locked->ends_at?->toIso8601String()];
			$action = $data['action'];

			if ($action === 'change_plan') {
				$target = $plans->get($data['plan']);
				$expectedAmount = $target['key'] === $locked->plan ? ($locked->price_amount ?? $target['price']) : $target['price'];
				$expectedCurrency = $target['key'] === $locked->plan ? ($locked->price_currency ?? $target['currency']) : $target['currency'];
				$payment = $this->ensurePaidReference(
					$organization->id,
					$locked->id,
					$target,
					$data['payment_reference'],
					$expectedAmount,
					$expectedCurrency,
				);
				$employeeSeats = $organization->users()->whereNotIn('role', ['client', 'platform_admin'])->count();
				if ($target['max_users'] !== null && $employeeSeats > $target['max_users']) {
					throw ValidationException::withMessages(['plan' => 'Число сотрудников превышает лимит выбранного тарифа.']);
				}
				if (! in_array('branches', $target['features'] ?? [], true)
					&& $organization->branches()->where('is_default', false)->exists()) {
					throw ValidationException::withMessages(['plan' => 'Для переноса данных дополнительных филиалов перед сменой тарифа обратитесь в поддержку.']);
				}
				$locked->update([
					'plan' => $target['key'],
					'max_users' => $target['max_users'] ?? 0,
					'price_amount' => $expectedAmount,
					'price_currency' => $expectedCurrency,
					'status' => 'active',
					'trial_ends_at' => null,
					'starts_at' => now(),
					'ends_at' => now()->addMonth(),
				]);
				$payment->update(['applied_at' => now()]);
			} elseif ($action === 'activate') {
				$target = $plans->get($locked->plan);
				$payment = $this->ensurePaidReference($organization->id, $locked->id, $target, $data['payment_reference'], $locked->price_amount ?? $target['price'], $locked->price_currency ?? $target['currency']);
				$this->ensureSeatLimit($organization, $target['max_users']);
				$locked->update(['status' => 'active', 'trial_ends_at' => null, 'starts_at' => now(), 'ends_at' => now()->addMonth()]);
				$payment->update(['applied_at' => now()]);
			} elseif ($action === 'extend') {
				if ($locked->status !== 'active') {
					throw ValidationException::withMessages(['action' => 'Продлить можно только активную подписку.']);
				}
				$target = $plans->get($locked->plan);
				$payment = $this->ensurePaidReference($organization->id, $locked->id, $target, $data['payment_reference'], $locked->price_amount ?? $target['price'], $locked->price_currency ?? $target['currency']);
				$baseDate = $locked->ends_at?->isFuture() ? $locked->ends_at->copy() : now();
				$locked->update(['ends_at' => $baseDate->addMonth()]);
				$payment->update(['applied_at' => now()]);
			} elseif ($action === 'suspend') {
				if ($locked->status === 'cancelled') {
					throw ValidationException::withMessages(['action' => 'Отменённую подписку нельзя приостановить.']);
				}
				$locked->update(['status' => 'suspended']);
			} elseif ($action === 'reactivate') {
				$target = $plans->get($locked->plan);
				$this->ensureSeatLimit($organization, $target['max_users']);
				$latestAppliedPayment = SaasPayment::query()
					->where('subscription_id', $locked->id)
					->whereNotNull('applied_at')
					->orderByDesc('applied_at')->orderByDesc('id')
					->first();
				$hasPaidCoverage = $locked->ends_at?->isFuture() && $latestAppliedPayment?->status === 'paid';
				$payment = null;
				if (! $hasPaidCoverage) {
					if (! filled($data['payment_reference'] ?? null)) {
						throw ValidationException::withMessages(['payment_reference' => 'Для возобновления нужен reference неиспользованного оплаченного SaaS-платежа.']);
					}
					$payment = $this->ensurePaidReference($organization->id, $locked->id, $target, $data['payment_reference'], $locked->price_amount ?? $target['price'], $locked->price_currency ?? $target['currency']);
				}
				$endsAt = $hasPaidCoverage ? $locked->ends_at : now()->addMonth();
				$locked->update(['status' => 'active', 'trial_ends_at' => null, 'starts_at' => $locked->starts_at ?? now(), 'ends_at' => $endsAt]);
				$payment?->update(['applied_at' => now()]);
			} else {
				$locked->update(['status' => 'cancelled']);
			}

			ActivityLog::create([
				'organization_id' => $organization->id,
				'user_id' => $request->user()->id,
				'action' => 'subscription.admin_'.$action,
				'subject_type' => $locked->getMorphClass(),
				'subject_id' => $locked->id,
				'metadata' => ['operation' => $action, 'before' => $before, 'after' => [
					'status' => $locked->status, 'plan' => $locked->plan, 'ends_at' => $locked->ends_at?->toIso8601String(),
				], 'payment_reference' => $data['payment_reference'] ?? null, 'note' => $data['note'] ?? null],
				'ip_address' => $request->ip(),
				'user_agent' => $request->userAgent(),
				'created_at' => now(),
			]);
		});

		return back()->with('success', 'Действие над подпиской выполнено и записано в журнал аудита.');
	}

	private function ensureSeatLimit(Organization $organization, ?int $limit): void
	{
		if ($limit === null) {
			return;
		}

		$employeeSeats = $organization->users()->whereNotIn('role', ['client', 'platform_admin'])->count();
		if ($employeeSeats > $limit) {
			throw ValidationException::withMessages(['action' => 'Число сотрудников превышает лимит тарифа.']);
		}
	}

	private function ensurePaidReference(int $organizationId, int $subscriptionId, array $plan, string $reference, int $expectedAmount, string $expectedCurrency): SaasPayment
	{
		$payment = SaasPayment::query()
			->where('organization_id', $organizationId)
			->where('subscription_id', $subscriptionId)
			->where('plan', $plan['key'])
			->where('status', 'paid')
			->where('reference', $reference)
			->lockForUpdate()
			->first();
		if (! $payment) {
			throw ValidationException::withMessages(['payment_reference' => 'Нужен подтверждённый платёж, связанный с этой подпиской и тарифом.']);
		}
		if ($payment->amount !== $expectedAmount || $payment->currency !== $expectedCurrency) {
			throw ValidationException::withMessages(['payment_reference' => 'Сумма и валюта оплаты должны совпадать с действующей ценой тарифа.']);
		}
		if ($payment->applied_at) {
			throw ValidationException::withMessages(['payment_reference' => 'Этот платёж уже применён к подписке.']);
		}

		return $payment;
	}
}