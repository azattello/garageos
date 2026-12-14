import { useForm } from '@inertiajs/react';
import { Check, Save } from 'lucide-react';
import AdminLayout from '../../../Layouts/AdminLayout';

type Plan = {
    id: number;
    key: string;
    name: string;
    price: number;
    currency: string;
    max_users: number | null;
    max_branches: number | null;
    features: string[];
    active: boolean;
};

type Props = {
    plans: Plan[];
    featureNames: Record<string, string>;
};

function PlanEditor({ plan, featureNames }: { plan: Plan; featureNames: Record<string, string> }) {
    const form = useForm({
        name: plan.name,
        price: String(plan.price),
        max_users: plan.max_users === null ? '' : String(plan.max_users),
        max_branches: plan.max_branches === null ? '' : String(plan.max_branches),
        features: plan.features,
        active: plan.active,
    });

    const toggleFeature = (feature: string) => {
        form.setData(
            'features',
            form.data.features.includes(feature)
                ? form.data.features.filter((item) => item !== feature)
                : [...form.data.features, feature],
        );
    };

    return (
        <form
            className="min-w-0 border-t-2 border-[var(--garage-accent)] pt-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.put(`/admin/plans/${plan.id}`, {
                    preserveScroll: true,
                    onSuccess: () => form.setDefaults(),
                });
            }}
        >
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p className="text-[10px] uppercase text-[var(--garage-text-muted)]">{plan.key}</p>
                    <h2 className="mt-1 text-xl font-semibold">{plan.name}</h2>
                </div>
                <label className="flex min-h-11 items-center gap-2 text-xs">
                    <input
                        checked={form.data.active}
                        onChange={(event) => form.setData('active', event.target.checked)}
                        type="checkbox"
                    />
                    Активен
                </label>
            </div>

            <div className="mt-4 grid gap-3 sm:grid-cols-2">
                <label className="text-xs">
                    <span className="mb-1 block text-[var(--garage-text-muted)]">Название тарифа</span>
                    <input
                        className="h-10 w-full border border-[var(--garage-border)] bg-[var(--garage-surface)] px-3"
                        maxLength={80}
                        onChange={(event) => form.setData('name', event.target.value)}
                        required
                        value={form.data.name}
                    />
                    {form.errors.name && <span className="mt-1 block text-[var(--garage-danger)]">{form.errors.name}</span>}
                </label>
                <label className="text-xs">
                    <span className="mb-1 block text-[var(--garage-text-muted)]">Цена за месяц (₸)</span>
                    <input
                        className="h-10 w-full border border-[var(--garage-border)] bg-[var(--garage-surface)] px-3"
                        min="0"
                        onChange={(event) => form.setData('price', event.target.value)}
                        required
                        type="number"
                        value={form.data.price}
                    />
                    {form.errors.price && <span className="mt-1 block text-[var(--garage-danger)]">{form.errors.price}</span>}
                </label>
                <label className="text-xs">
                    <span className="mb-1 block text-[var(--garage-text-muted)]">Сотрудники (пусто — безлимит)</span>
                    <input
                        className="h-10 w-full border border-[var(--garage-border)] bg-[var(--garage-surface)] px-3"
                        min="1"
                        onChange={(event) => form.setData('max_users', event.target.value)}
                        type="number"
                        value={form.data.max_users}
                    />
                    {form.errors.max_users && <span className="mt-1 block text-[var(--garage-danger)]">{form.errors.max_users}</span>}
                </label>
                <label className="text-xs">
                    <span className="mb-1 block text-[var(--garage-text-muted)]">Филиалы (0 — недоступны, пусто — безлимит)</span>
                    <input
                        className="h-10 w-full border border-[var(--garage-border)] bg-[var(--garage-surface)] px-3"
                        min="0"
                        onChange={(event) => form.setData('max_branches', event.target.value)}
                        type="number"
                        value={form.data.max_branches}
                    />
                    {form.errors.max_branches && <span className="mt-1 block text-[var(--garage-danger)]">{form.errors.max_branches}</span>}
                </label>
            </div>

            {form.errors.active && <p className="mt-2 text-xs text-[var(--garage-danger)]">{form.errors.active}</p>}
            {form.errors.features && <p className="mt-2 text-xs text-[var(--garage-danger)]">{form.errors.features}</p>}

            <h3 className="mt-5 text-[10px] font-semibold uppercase text-[var(--garage-text-muted)]">Возможности тарифа</h3>
            <div className="mt-2 grid gap-1 sm:grid-cols-2">
                {Object.entries(featureNames).map(([feature, label]) => (
                    <label className="flex min-h-10 items-center gap-2 text-xs text-[var(--garage-text-secondary)]" key={feature}>
                        <input
                            checked={form.data.features.includes(feature)}
                            onChange={() => toggleFeature(feature)}
                            type="checkbox"
                        />
                        {label}
                    </label>
                ))}
            </div>

            <button
                className="mt-5 inline-flex min-h-11 items-center gap-2 bg-[var(--garage-accent)] px-4 text-sm font-semibold text-[var(--garage-background)] disabled:opacity-60"
                disabled={form.processing}
                type="submit"
            >
                {form.processing ? <Check aria-hidden="true" size={16} /> : <Save aria-hidden="true" size={16} />}
                Сохранить тариф
            </button>
        </form>
    );
}

export default function Index({ plans, featureNames }: Props) {
    return (
        <AdminLayout title="Тарифы">
            <div>
                <p className="text-[11px] uppercase text-[var(--garage-text-muted)]">Plan catalog</p>
                <h1 className="mt-1 text-2xl font-semibold">Тарифы GarageOS</h1>
                <p className="mt-1 text-xs text-[var(--garage-text-secondary)]">
                    Цена и доступы здесь управляют витриной и проверками функций в приложении.
                </p>
            </div>
            <div className="mt-5 border-l-2 border-[var(--garage-info)] bg-[var(--garage-surface)] px-4 py-3 text-xs leading-5 text-[var(--garage-text-secondary)]">
                Новые цены применяются к новым подпискам. Существующие организации сохраняют цену, зафиксированную в подписке. Пустое ограничение по сотрудникам или филиалам означает безлимит.
            </div>
            <section className="mt-6 grid gap-8 xl:grid-cols-2">
                {plans.map((plan) => (
                    <PlanEditor featureNames={featureNames} key={plan.id} plan={plan} />
                ))}
            </section>
        </AdminLayout>
    );
}
