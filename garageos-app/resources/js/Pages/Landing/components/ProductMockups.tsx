import { ArrowUpRight, Check, ShieldCheck } from 'lucide-react';

type MockupImage = {
    src: string;
    alt: string;
};

type MacBrowserMockupProps = MockupImage & {
    address?: string;
    label?: string;
    priority?: boolean;
    className?: string;
};

export function MacBrowserMockup({
    src,
    alt,
    address = 'app.garageos.kz',
    label = 'GarageOS Demo',
    priority = false,
    className = '',
}: MacBrowserMockupProps) {
    return (
        <figure className={`product-mac-browser ${className}`}>
            <div className="product-mac-toolbar">
                <span className="product-mac-controls" aria-hidden="true"><i /><i /><i /></span>
                <span className="product-mac-address"><ShieldCheck size={12} />{address}</span>
                <span className="product-mac-label">{label}</span>
            </div>
            <div className="product-mac-screen">
                <img src={src} alt={alt} loading={priority ? 'eager' : 'lazy'} decoding="async" fetchPriority={priority ? 'high' : 'auto'} />
            </div>
        </figure>
    );
}

export function DesktopProductMockup({ src, alt, className = '' }: MockupImage & { className?: string }) {
    return (
        <div className={`product-desktop-device ${className}`}>
            <div className="product-desktop-screen">
                <img src={src} alt={alt} loading="lazy" decoding="async" />
            </div>
            <div className="product-desktop-stand" aria-hidden="true"><span /></div>
        </div>
    );
}

export function IPhoneMockup({ src, alt, className = '' }: MockupImage & { className?: string }) {
    return (
        <figure className={`product-iphone ${className}`}>
            <div className="product-iphone-screen">
                <img src={src} alt={alt} loading="lazy" decoding="async" />
            </div>
            <span className="product-iphone-island" aria-hidden="true" />
        </figure>
    );
}

export function FloatingDashboardCard() {
    return (
        <div className="product-floating-card" aria-label="GarageOS связывает этапы работы сервиса">
            <span className="product-floating-icon"><Check size={15} /></span>
            <span><b>Всё в одном рабочем пространстве</b><small>Клиенты · записи · заказ-наряды</small></span>
            <ArrowUpRight size={15} aria-hidden="true" />
        </div>
    );
}

export function ProductShowcase({
    index,
    title,
    description,
    src,
    alt,
}: {
    index: string;
    title: string;
    description: string;
} & MockupImage) {
    return (
        <article className="product-showcase-card">
            <MacBrowserMockup src={src} alt={alt} label="Демонстрационные данные" />
            <div className="product-showcase-copy">
                <span>{index} / GARAGEOS</span>
                <h3>{title}</h3>
                <p>{description}</p>
            </div>
        </article>
    );
}

export function DeviceComparison() {
    return (
        <div className="product-device-comparison" aria-label="GarageOS на компьютере и телефоне">
            <div className="product-device-desktop">
                <DesktopProductMockup src="/images/product/dashboard-desktop.png" alt="Реальный экран GarageOS на компьютере: обзор демо-автосервиса" />
                <span>Рабочее пространство на компьютере</span>
            </div>
            <div className="product-device-mobile">
                <IPhoneMockup src="/images/product/dashboard-mobile.png" alt="Реальный экран GarageOS на мобильном телефоне: обзор демо-автосервиса" />
                <span>Те же данные на телефоне</span>
            </div>
        </div>
    );
}
