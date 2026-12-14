type BrandLogoProps = {
    className?: string;
    compact?: boolean;
    showName?: boolean;
    theme?: 'app' | 'landing' | 'light';
};

export default function BrandLogo({
    className = '',
    compact = false,
    showName = true,
    theme = 'app',
}: BrandLogoProps) {
    const lightLogoClass = theme === 'app'
        ? 'dark:hidden'
        : theme === 'landing'
            ? 'brand-logo-theme-light'
            : '';
    const darkLogoClass = theme === 'app'
        ? 'hidden dark:block'
        : theme === 'landing'
            ? 'hidden brand-logo-theme-dark'
            : 'hidden';
    const logo = (
        <picture className={`block shrink-0 ${className || 'h-10 w-[72px]'}`}>
            <img
                alt={showName ? 'GarageOS' : ''}
                className={`h-full w-full object-contain ${lightLogoClass}`}
                src="/images/garageos-logo-light.png"
            />
            <img
                alt={showName ? 'GarageOS' : ''}
                className={`h-full w-full object-contain ${darkLogoClass}`}
                src="/images/garageos-logo-dark.png"
            />
        </picture>
    );

    if (!compact || !showName) {
        return logo;
    }

    return (
        <div className="flex items-center gap-3.5">
            {logo}
            <p className="text-[11px] text-[var(--garage-text-muted)]">Операционная платформа</p>
        </div>
    );
}
