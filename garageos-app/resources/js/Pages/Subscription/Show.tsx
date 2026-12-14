import { Form, Link } from '@inertiajs/react';
import { BadgeCheck, Check, CreditCard, LockKeyhole, Users, X, type LucideIcon } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { contactLinks, type SupportContact } from '../../lib/contacts';

type Plan = { key: string; name: string; price: number; max_users: number | null; max_branches: number | null; features: string[] };
type Props = {
    subscription?: { plan: string; status: string; max_users: number | null; ends_at?: string | null; trial_ends_at?: string | null } | null;
    plans: Plan[];
    employeeSeats: number;
    pendingRequest?: { requested_plan: string } | null;
    organizationName: string;
    organizationStatus: string;
    isDemo: boolean;
    blockedMessage?: string | null;
    featureUnavailable?: string | null;
    subscriptionExpired?: string | null;
    paymentRequired?: string | null;
    supportContact: SupportContact;
    canManageSubscription: boolean;
};

const money = (value: number) => `${value.toLocaleString('ru-RU')} ₸ / мес.`;
const formatDate = (value?: string | null) => (value ? new Date(value).toLocaleDateString('ru-RU') : '—');

const featureNames: Record<string, string> = {
    clients: 'Клиенты',
    cars: 'Автомобили',
    appointments: 'Записи и календарь',
    orders: 'Заказ-наряды',
    kanban: 'Доска заказов',
    services: 'Услуги',
    employees: 'Сотрудники',
    vehicle_history: 'История автомобиля',
    photos: 'Фотографии',
    payments: 'Оплаты',
    debt_control: 'Контроль задолженности',
    basic_analytics: 'Базовая аналитика',
    notifications: 'Уведомления',
    public_order: 'Страница заказа для клиента',
    inventory: 'Склад и запчасти',
    expenses: 'Расходы',
    advanced_analytics: 'Расширенная аналитика',
    financial_reports: 'Финансовые отчёты',
    employee_workload: 'Загрузка сотрудников',
    branches: 'Филиалы без ограничения количества',
};

const statusLabels: Record<string, string> = {
    trialing: 'Пробный период',
    active: 'Активна',
    pending_payment: 'Ожидает оплаты',
    expired: 'Завершена',
    suspended: 'Приостановлена',
    cancelled: 'Отменена',
};

export default function Show({
    subscription,
    plans,
    employeeSeats,
    pendingRequest,
    organizationName,
    organizationStatus,
    isDemo,
    blockedMessage,
    featureUnavailable,
    subscriptionExpired,
    paymentRequired,
    supportContact,
    canManageSubscription,
}: Props) {
    const blocked = organizationStatus !== 'active';
    const status = subscription?.status;
    const currentPlan = plans.find((plan) => plan.key === subscription?.plan);
    const pendingPlan = plans.find((plan) => plan.key === pendingRequest?.requested_plan);
    const hasAccess = !blocked && (status === 'trialing' || status === 'active');
    // A trial or an expired period can be turned into a paid one on the same plan.
    const canBuyCurrentPlan = status === 'trialing' || status === 'expired';
    const unavailableFeature = featureUnavailable ? featureNames[featureUnavailable] || featureUnavailable : null;
    const statusLabel = blocked ? 'Доступ закрыт' : (status && statusLabels[status]) || 'Не активна';

    const notice = blocked
        ? { title: 'Доступ организации закрыт', text: blockedMessage || 'Свяжитесь с GarageOS, чтобы восстановить доступ.' }
        : paymentRequired
          ? { title: 'Ожидается оплата', text: paymentRequired }
          : status === 'expired'
            ? {
                  title: subscriptionExpired || 'Пробный период или подписка завершены.',
                  text: pendingPlan
                      ? 'Ваши данные сохранены. Доступ откроется после подтверждения оплаты.'
                      : 'Ваши данные сохранены. Выберите тариф, и после подтверждения оплаты работа продолжится с того же места.',
              }
            : subscriptionExpired
              ? { title: statusLabel, text: subscriptionExpired }
              : unavailableFeature
                ? { title: `«${unavailableFeature}» доступна в Business`, text: 'Выберите Business ниже, чтобы открыть этот раздел.' }
                : null;

    const contacts = contactLinks(
        supportContact,
        pendingPlan
            ? `Здравствуйте! Организация «${organizationName}»: отправили заявку на тариф ${pendingPlan.name}. Пришлите, пожалуйста, реквизиты для оплаты.`
            : `Здравствуйте! Организация «${organizationName}»: вопрос по тарифу GarageOS.`,
    );

    const statusDetail =
        status === 'trialing'
            ? `до ${formatDate(subscription?.trial_ends_at)}`
            : status === 'expired'
              ? `закончилась ${formatDate(subscription?.ends_at ?? subscription?.trial_ends_at)}`
              : subscription?.ends_at
                ? `оплачено до ${formatDate(subscription.ends_at)}`
                : 'срок не указан';

    return (
        <AppLayout>
            <div className="mx-auto max-w-4xl">
                <h1 className="text-2xl font-semibold">Тариф и оплата</h1>

                {notice && (
                    <div className="mt-5 flex gap-3 border-l-2 border-[var(--garage-warning)] bg-[var(--garage-surface)] p-4" role="status">
                        <LockKeyhole aria-hidden="true" className="shrink-0 text-[var(--garage-warning)]" size={17} />
                        <div>
                            <p className="text-sm font-semibold">{notice.title}</p>
                            <p className="mt-1 text-sm text-[var(--garage-text-secondary)]">{notice.text}</p>
                        </div>
                    </div>
                )}

                {pendingPlan && (
                    <section className="mt-5 rounded-md border border-[var(--garage-accent)] bg-[var(--garage-surface)] p-4">
                        <h2 className="text-sm font-semibold">Заявка на {pendingPlan.name} принята</h2>
                        <p className="mt-1 text-sm leading-6 text-[var(--garage-text-secondary)]">
                            К оплате {pendingPlan.price.toLocaleString('ru-RU')} ₸ за месяц. Напишите нам, чтобы получить реквизиты. Месяц начинается, когда мы подтвердим оплату.
                        </p>
                        <Contacts links={contacts} />
                    </section>
                )}

                <section className="mt-5 grid gap-3 sm:grid-cols-3">
                    <Summary detail={currentPlan ? money(currentPlan.price) : 'Тариф не назначен'} icon={CreditCard} label="Тариф" value={currentPlan?.name || subscription?.plan || '—'} />
                    <Summary
                        detail="клиентские кабинеты не учитываются"
                        icon={Users}
                        label="Сотрудники"
                        value={currentPlan?.max_users === null ? `${employeeSeats} / без ограничений` : `${employeeSeats} / ${currentPlan?.max_users ?? subscription?.max_users ?? 0}`}
                    />
                    <Summary detail={statusDetail} icon={BadgeCheck} label="Статус" value={statusLabel} />
                </section>

                <section className="mt-7">
                    <h2 className="text-sm font-semibold">Выберите тариф</h2>
                    <div className="mt-3 grid gap-3 md:grid-cols-2">
                        {plans.map((plan) => {
                            const isCurrent = plan.key === subscription?.plan;
                            const requested = pendingRequest?.requested_plan === plan.key;
                            const overSeatLimit = plan.max_users !== null && employeeSeats > plan.max_users;
                            const missingFeatures = Object.keys(featureNames).filter((feature) => !plan.features.includes(feature));

                            return (
                                <article className={`rounded-md border bg-[var(--garage-surface)] p-5 ${isCurrent ? 'border-[var(--garage-accent)]' : 'border-[var(--garage-border)]'}`} key={plan.key}>
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <h3 className="text-base font-semibold">{plan.name}</h3>
                                            <p className="mt-1 text-sm text-[var(--garage-text-secondary)]">{money(plan.price)}</p>
                                        </div>
                                        <span className="text-xs text-[var(--garage-text-muted)]">{plan.max_users === null ? 'Сотрудники без ограничений' : `до ${plan.max_users} сотрудников`}</span>
                                    </div>

                                    <div className="mt-4">
                                        {requested ? (
                                            <span className="inline-flex min-h-11 items-center text-sm text-[var(--garage-warning)]">Заявка ожидает оплаты</span>
                                        ) : isCurrent && !canBuyCurrentPlan ? (
                                            <span className="inline-flex min-h-11 items-center rounded-md border border-[var(--garage-border)] px-4 text-sm">Текущий тариф</span>
                                        ) : canManageSubscription ? (
                                            <Form action="/subscription/plan-change" method="post" options={{ preserveScroll: false }}>
                                                {({ processing, errors }) => (
                                                    <>
                                                        <input name="plan" type="hidden" value={plan.key} />
                                                        <button
                                                            className="min-h-11 w-full rounded-md bg-[var(--garage-accent)] px-4 text-sm font-semibold text-[var(--garage-background)] disabled:opacity-50"
                                                            disabled={processing || blocked || overSeatLimit || Boolean(pendingRequest)}
                                                            type="submit"
                                                        >
                                                            {overSeatLimit ? 'Сначала уменьшите число сотрудников' : processing ? 'Отправляем...' : `Подключить ${plan.name}`}
                                                        </button>
                                                        {errors.plan && <p className="mt-2 text-xs text-[var(--garage-error)]" role="alert">{errors.plan}</p>}
                                                    </>
                                                )}
                                            </Form>
                                        ) : (
                                            <span className="text-xs text-[var(--garage-text-muted)]">
                                                {isDemo ? 'Чтобы подключить тариф, создайте свой аккаунт.' : 'Подключить тариф может владелец организации.'}
                                            </span>
                                        )}
                                    </div>

                                    <ul className="mt-4 grid gap-1.5 sm:grid-cols-2">
                                        {plan.features.map((feature) => (
                                            <li className="flex items-start gap-2 text-xs text-[var(--garage-text-secondary)]" key={feature}>
                                                <Check aria-hidden="true" className="shrink-0 text-[var(--garage-accent)]" size={14} />
                                                {featureNames[feature] || feature}
                                            </li>
                                        ))}
                                    </ul>
                                    {missingFeatures.length > 0 && (
                                        <>
                                            <p className="mt-4 text-xs font-semibold text-[var(--garage-text-muted)]">Не входит</p>
                                            <ul className="mt-2 grid gap-1.5 sm:grid-cols-2">
                                                {missingFeatures.map((feature) => (
                                                    <li className="flex items-start gap-2 text-xs text-[var(--garage-text-muted)]" key={feature}>
                                                        <X aria-hidden="true" className="shrink-0" size={14} />
                                                        {featureNames[feature]}
                                                    </li>
                                                ))}
                                            </ul>
                                        </>
                                    )}
                                </article>
                            );
                        })}
                    </div>
                </section>

                <section className="mt-5 rounded-md border border-[var(--garage-border)] bg-[var(--garage-surface)] p-4">
                    <h2 className="text-sm font-semibold">Как оплатить</h2>
                    <ol className="mt-2 list-decimal space-y-1 pl-4 text-sm leading-6 text-[var(--garage-text-secondary)]">
                        <li>Владелец нажимает «Подключить» на нужном тарифе.</li>
                        <li>Мы согласуем с вами реквизиты, вы оплачиваете переводом.</li>
                        <li>После проверки платежа доступ открывается на месяц.</li>
                    </ol>
                    <p className="mt-2 text-xs leading-5 text-[var(--garage-text-muted)]">Автоматических списаний нет.</p>
                    {!pendingPlan && <Contacts links={contacts} />}
                </section>

                {hasAccess && (
                    <Link className="mt-6 inline-flex min-h-11 items-center rounded-md border border-[var(--garage-border)] px-4 text-sm text-[var(--garage-text-secondary)]" href="/dashboard">
                        Вернуться к работе
                    </Link>
                )}
            </div>
        </AppLayout>
    );
}

function Contacts({ links }: { links: ReturnType<typeof contactLinks> }) {
    if (links.length === 0) return null;

    return (
        <div className="mt-3 flex flex-wrap gap-2">
            {links.map(({ key, label, href, external }) => (
                <a
                    className="inline-flex min-h-11 items-center rounded-md border border-[var(--garage-border)] px-4 text-sm font-medium text-[var(--garage-text)] hover:bg-[var(--garage-surface-secondary)]"
                    href={href}
                    key={key}
                    {...(external ? { rel: 'noreferrer', target: '_blank' } : {})}
                >
                    {label}
                </a>
            ))}
        </div>
    );
}

function Summary({ icon: Icon, label, value, detail }: { icon: LucideIcon; label: string; value: string; detail: string }) {
    return (
        <article className="rounded-md border border-[var(--garage-border)] bg-[var(--garage-surface)] p-4">
            <div className="flex items-center justify-between">
                <p className="text-xs text-[var(--garage-text-muted)]">{label}</p>
                <Icon aria-hidden="true" className="text-[var(--garage-text-muted)]" size={15} />
            </div>
            <p className="mt-3 text-lg font-semibold">{value}</p>
            <p className="mt-1 text-xs text-[var(--garage-text-muted)]">{detail}</p>
        </article>
    );
}
