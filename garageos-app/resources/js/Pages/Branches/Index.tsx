import { Form, useForm } from '@inertiajs/react';
import { MapPin, Plus, Save } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

type Branch = {
    id: number;
    name: string;
    address: string | null;
    phone: string | null;
    is_default: boolean;
    active: boolean;
};

type Props = {
    branches: Branch[];
    activeBranchId: number;
    canManage: boolean;
    unlimitedBranches: boolean;
};

function BranchEditor({ branch }: { branch: Branch }) {
    const form = useForm({
        name: branch.name,
        address: branch.address ?? '',
        phone: branch.phone ?? '',
    });

    return (
        <form
            className="grid gap-3 border-t border-[var(--garage-border)] py-4 sm:grid-cols-2"
            onSubmit={(event) => {
                event.preventDefault();
                form.put(`/branches/${branch.id}`, { preserveScroll: true });
            }}
        >
            <label className="grid gap-1 text-xs">
                Название
                <input className="h-10 border border-[var(--garage-border)] bg-[var(--garage-background)] px-3" maxLength={120} onChange={(event) => form.setData('name', event.target.value)} required value={form.data.name} />
                {form.errors.name && <span className="text-[var(--garage-error)]">{form.errors.name}</span>}
            </label>
            <label className="grid gap-1 text-xs">
                Адрес
                <input className="h-10 border border-[var(--garage-border)] bg-[var(--garage-background)] px-3" maxLength={255} onChange={(event) => form.setData('address', event.target.value)} value={form.data.address} />
                {form.errors.address && <span className="text-[var(--garage-error)]">{form.errors.address}</span>}
            </label>
            <label className="grid gap-1 text-xs">
                Телефон
                <input className="h-10 border border-[var(--garage-border)] bg-[var(--garage-background)] px-3" maxLength={50} onChange={(event) => form.setData('phone', event.target.value)} type="tel" value={form.data.phone} />
                {form.errors.phone && <span className="text-[var(--garage-error)]">{form.errors.phone}</span>}
            </label>
            <div className="flex items-end">
                <button className="inline-flex min-h-10 items-center gap-2 border border-[var(--garage-border)] px-3 text-xs disabled:opacity-60" disabled={form.processing} type="submit">
                    <Save aria-hidden="true" size={14} /> Сохранить
                </button>
            </div>
        </form>
    );
}

export default function Index({ branches, activeBranchId, canManage, unlimitedBranches }: Props) {
    const createForm = useForm({ name: '', address: '', phone: '' });

    return (
        <AppLayout>
            <div className="mx-auto max-w-5xl">
                <p className="text-xs font-medium uppercase tracking-[0.16em] text-[var(--garage-text-muted)]">Организация</p>
                <h1 className="mt-2 text-2xl font-semibold">Филиалы</h1>
                <p className="mt-2 max-w-2xl text-sm leading-6 text-[var(--garage-text-secondary)]">
                    Записи, заказ-наряды, расходы и складские остатки привязаны к выбранному филиалу. Клиенты, автомобили и сотрудники общие для организации.
                </p>
                <div className="mt-4 border-l-2 border-[var(--garage-info)] bg-[var(--garage-surface)] px-4 py-3 text-xs leading-5 text-[var(--garage-text-secondary)]">
                    {unlimitedBranches ? 'В тарифе Business количество филиалов не ограничено.' : 'Количество филиалов определяется тарифом.'} Доступ к данным филиалов общий для сотрудников организации; переключатель меняет контекст и фильтры, но не права доступа.
                </div>

                {canManage && (
                    <form
                        className="mt-6 grid gap-3 border border-[var(--garage-border)] bg-[var(--garage-surface)] p-4 sm:grid-cols-2 lg:grid-cols-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            createForm.post('/branches', {
                                preserveScroll: true,
                                onSuccess: () => createForm.reset(),
                            });
                        }}
                    >
                        <label className="grid gap-1 text-xs">
                            Название филиала
                            <input className="h-10 border border-[var(--garage-border)] bg-[var(--garage-background)] px-3" maxLength={120} onChange={(event) => createForm.setData('name', event.target.value)} required value={createForm.data.name} />
                            {createForm.errors.name && <span className="text-[var(--garage-error)]">{createForm.errors.name}</span>}
                        </label>
                        <label className="grid gap-1 text-xs">
                            Адрес
                            <input className="h-10 border border-[var(--garage-border)] bg-[var(--garage-background)] px-3" maxLength={255} onChange={(event) => createForm.setData('address', event.target.value)} value={createForm.data.address} />
                            {createForm.errors.address && <span className="text-[var(--garage-error)]">{createForm.errors.address}</span>}
                        </label>
                        <label className="grid gap-1 text-xs">
                            Телефон
                            <input className="h-10 border border-[var(--garage-border)] bg-[var(--garage-background)] px-3" maxLength={50} onChange={(event) => createForm.setData('phone', event.target.value)} type="tel" value={createForm.data.phone} />
                            {createForm.errors.phone && <span className="text-[var(--garage-error)]">{createForm.errors.phone}</span>}
                        </label>
                        <div className="flex items-end">
                            <button className="inline-flex min-h-10 items-center gap-2 bg-[var(--garage-accent)] px-3 text-xs font-semibold text-[var(--garage-background)] disabled:opacity-60" disabled={createForm.processing} type="submit">
                                <Plus aria-hidden="true" size={15} /> Добавить филиал
                            </button>
                        </div>
                    </form>
                )}

                <section className="mt-6 divide-y divide-[var(--garage-border)] border-y border-[var(--garage-border)]">
                    {branches.map((branch) => (
                        <article className="py-4" key={branch.id}>
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div className="flex min-w-0 items-center gap-3">
                                    <MapPin aria-hidden="true" className="shrink-0 text-[var(--garage-accent)]" size={17} />
                                    <div className="min-w-0">
                                        <h2 className="truncate text-sm font-semibold">{branch.name}</h2>
                                        <p className="mt-1 text-xs text-[var(--garage-text-muted)]">
                                            {branch.is_default ? 'Основной филиал' : branch.active ? 'Активен' : 'Отключён'}
                                            {branch.address ? ` · ${branch.address}` : ''}
                                            {branch.phone ? ` · ${branch.phone}` : ''}
                                        </p>
                                    </div>
                                </div>
                                {branch.id === activeBranchId && <span className="border border-[var(--garage-accent)] px-2 py-1 text-[10px] text-[var(--garage-accent)]">Выбран</span>}
                                {canManage && !branch.is_default && (
                                    <Form action={`/branches/${branch.id}/status`} method="post">
                                        <input name="active" type="hidden" value={branch.active ? '0' : '1'} />
                                        <button className="min-h-10 border border-[var(--garage-border)] px-3 text-xs" type="submit">
                                            {branch.active ? 'Отключить' : 'Включить'}
                                        </button>
                                    </Form>
                                )}
                            </div>
                            {canManage && <BranchEditor branch={branch} />}
                        </article>
                    ))}
                </section>
            </div>
        </AppLayout>
    );
}
