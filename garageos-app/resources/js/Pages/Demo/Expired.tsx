import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Clock3 } from 'lucide-react';

export default function Expired() {
    return (
        <main className="grid min-h-screen place-items-center bg-[var(--garage-background)] px-4 py-10 text-[var(--garage-text)]">
            <Head title="Демо-сессия завершена" />
            <section className="w-full max-w-md rounded-xl border border-[var(--garage-border)] bg-[var(--garage-surface)] p-6 text-center shadow-xl sm:p-8">
                <span className="mx-auto grid size-12 place-items-center rounded-full bg-[var(--garage-surface-secondary)] text-[var(--garage-accent)]">
                    <Clock3 size={22} />
                </span>
                <h1 className="mt-5 text-xl font-semibold">Демо-сессия завершена</h1>
                <p className="mt-2 text-sm leading-6 text-[var(--garage-text-secondary)]">
                    Временная рабочая область удаляется. Запустите новую демо-сессию или создайте собственный аккаунт.
                </p>
                <div className="mt-6 grid gap-2 sm:grid-cols-2">
                    <Link
                        as="button"
                        className="inline-flex h-10 items-center justify-center gap-2 rounded-md bg-[var(--garage-accent)] px-3 text-xs font-semibold text-[var(--garage-background)]"
                        href="/demo/start"
                        method="post"
                    >
                        Запустить демо <ArrowRight size={15} />
                    </Link>
                    <Link
                        className="inline-flex h-10 items-center justify-center rounded-md border border-[var(--garage-border)] px-3 text-xs font-medium"
                        href="/register"
                    >
                        Создать аккаунт
                    </Link>
                </div>
            </section>
        </main>
    );
}
