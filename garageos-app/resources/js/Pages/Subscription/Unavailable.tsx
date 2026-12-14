import { AlertCircle, CreditCard, ExternalLink } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

type Props = {
    blockedMessage?: string | null;
    featureUnavailable?: string | null;
    subscriptionExpired?: string | null;
    paymentRequired?: string | null;
    supportContact: Record<string, string>;
};

export default function Unavailable({
    blockedMessage,
    featureUnavailable,
    subscriptionExpired,
    paymentRequired,
    supportContact,
}: Props) {
    const reason =
        blockedMessage ||
        paymentRequired ||
        subscriptionExpired ||
        (featureUnavailable ? 'Эта функция временно недоступна на текущем тарифе.' : null);

    return (
        <AppLayout>
            <section
                aria-labelledby="billing-unavailable-title"
                className="mx-auto mt-8 max-w-2xl rounded-xl border border-[var(--garage-border)] bg-[var(--garage-surface)] p-5 sm:mt-14 sm:p-8"
            >
                <div className="grid size-11 place-items-center rounded-lg border border-[var(--garage-border)] bg-[var(--garage-surface-secondary)] text-[var(--garage-text-secondary)]">
                    {reason ? <AlertCircle size={21} /> : <CreditCard size={21} />}
                </div>
                <h1
                    className="mt-5 text-xl font-semibold tracking-tight sm:text-2xl"
                    id="billing-unavailable-title"
                >
                    {paymentRequired ? 'Ожидается подтверждение оплаты' : reason ? 'Требуется внимание к доступу' : 'Тарифы и оплата временно отключены'}
                </h1>
                <p className="mt-2 text-sm leading-6 text-[var(--garage-text-secondary)]">
                    {reason ??
                        'Мы подключаем платёжную систему. Просмотр тарифов и самостоятельное изменение плана снова появятся после завершения интеграции.'}
                </p>
                {reason && (
                    <p className="mt-3 text-sm leading-6 text-[var(--garage-text-secondary)]">
                        {paymentRequired
                            ? 'Платёжная система пока не подключена. Администратор платформы подтвердит поступление и откроет доступ.'
                            : 'Чтобы восстановить доступ или уточнить статус аккаунта, обратитесь к владельцу организации или в поддержку.'}
                    </p>
                )}
                {(supportContact.support_email ||
                    supportContact.support_phone ||
                    supportContact.support_url) && (
                    <div className="mt-6 flex flex-wrap gap-3 border-t border-[var(--garage-border-subtle)] pt-5">
                        {supportContact.support_email && (
                            <a
                                className="inline-flex min-h-10 items-center gap-2 rounded-md border border-[var(--garage-border)] px-3 text-xs font-medium text-[var(--garage-text)] hover:bg-[var(--garage-surface-secondary)]"
                                href={`mailto:${supportContact.support_email}`}
                            >
                                {supportContact.support_email}
                            </a>
                        )}
                        {supportContact.support_phone && (
                            <a
                                className="inline-flex min-h-10 items-center rounded-md border border-[var(--garage-border)] px-3 text-xs font-medium text-[var(--garage-text)] hover:bg-[var(--garage-surface-secondary)]"
                                href={`tel:${supportContact.support_phone}`}
                            >
                                {supportContact.support_phone}
                            </a>
                        )}
                        {supportContact.support_url && (
                            <a
                                className="inline-flex min-h-10 items-center gap-2 rounded-md border border-[var(--garage-border)] px-3 text-xs font-medium text-[var(--garage-text)] hover:bg-[var(--garage-surface-secondary)]"
                                href={supportContact.support_url}
                                rel="noreferrer"
                                target="_blank"
                            >
                                Поддержка <ExternalLink aria-hidden="true" size={13} />
                            </a>
                        )}
                    </div>
                )}
            </section>
        </AppLayout>
    );
}
