export type SupportContact = {
    support_email?: string | null;
    support_phone?: string | null;
    support_whatsapp?: string | null;
    support_url?: string | null;
};

export type ContactLink = { key: string; label: string; href: string; external: boolean };

/** Builds a wa.me link; local numbers written as 8 7XX … are converted to the international 7 7XX … form. */
export function whatsappLink(phone: string, message: string): string | null {
    let digits = phone.replace(/\D/g, '');
    if (digits.length === 11 && digits.startsWith('8')) digits = `7${digits.slice(1)}`;
    if (digits.length < 10) return null;

    return `https://wa.me/${digits}?text=${encodeURIComponent(message)}`;
}

export function contactLinks(contact: SupportContact | undefined, message: string): ContactLink[] {
    const links: ContactLink[] = [];
    const whatsapp = contact?.support_whatsapp ? whatsappLink(contact.support_whatsapp, message) : null;

    if (whatsapp) links.push({ key: 'whatsapp', label: 'Написать в WhatsApp', href: whatsapp, external: true });
    if (contact?.support_phone) {
        links.push({
            key: 'phone',
            label: contact.support_phone,
            href: `tel:${contact.support_phone.replace(/[^\d+]/g, '')}`,
            external: false,
        });
    }
    if (contact?.support_email) {
        links.push({ key: 'email', label: contact.support_email, href: `mailto:${contact.support_email}`, external: false });
    }
    if (contact?.support_url) links.push({ key: 'url', label: 'Страница поддержки', href: contact.support_url, external: true });

    return links;
}
