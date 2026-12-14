<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->organization_id || $user->isPlatformAdmin()) {
            return $next($request);
        }

        if ($user->role === 'client') {
            abort_unless($request->routeIs('client-portal.*', 'logout'), 403);
            return $next($request);
        }

        $subscription = $user->organization->subscription;
        if ($user->organization->status !== 'active') {
            if ($request->routeIs('subscription')) {
                return $next($request);
            }

            $message = match ($user->organization->status) {
                'blocked' => 'Организация заблокирована администратором платформы.',
                'archived' => 'Организация архивирована администратором платформы.',
                default => 'Доступ организации отключён администратором платформы.',
            };

            return to_route('subscription')->with('organization_blocked', $message);
        }

        if ($subscription) {
            $subscription = app(\App\Actions\Subscriptions\ExpireSubscription::class)->handle($subscription);
        }

        $hasAccess = $subscription && (
            ($subscription->status === 'trialing' && $subscription->trial_ends_at?->isFuture())
            || ($subscription->status === 'active' && $subscription->ends_at?->isFuture())
        );

        if (! $hasAccess && ! $request->routeIs('subscription')) {
            if ($subscription?->status === 'pending_payment') {
                return to_route('subscription')->with('subscription_payment_required', 'Тариф назначен. Доступ откроется после регистрации и подтверждения оплаты администратором.');
            }

            $message = match ($subscription?->status) {
                'suspended' => 'Доступ по подписке приостановлен. Обратитесь к администратору платформы.',
                'cancelled' => 'Подписка отменена. Для восстановления доступа обратитесь к администратору платформы.',
                default => 'Пробный период или подписка завершены.',
            };

            return to_route('subscription')->with('subscription_expired', $message);
        }

        return $next($request);
    }
}
