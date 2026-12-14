import { Moon, Sun } from 'lucide-react';
import { useState } from 'react';

const storageKey = 'garageos-theme';

export default function ThemeToggle() {
    const [isDark, setIsDark] = useState(() =>
        document.documentElement.classList.contains('dark'),
    );

    const toggleTheme = () => {
        const nextIsDark = !isDark;
        const root = document.documentElement;
        root.classList.toggle('dark', nextIsDark);
        root.style.colorScheme = nextIsDark ? 'dark' : 'light';
        setIsDark(nextIsDark);

        try {
            window.localStorage.setItem(storageKey, nextIsDark ? 'dark' : 'light');
        } catch {
            // The theme still applies for this page when storage is unavailable.
        }
    };

    const label = isDark
        ? 'Переключить на светлую тему'
        : 'Переключить на тёмную тему';

    return (
        <button
            aria-label={label}
            aria-pressed={isDark}
            className="grid size-11 shrink-0 place-items-center rounded-full text-[var(--garage-text-muted)] transition-colors hover:bg-[var(--garage-surface-secondary)] hover:text-[var(--garage-text)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--garage-accent)]"
            onClick={toggleTheme}
            title={label}
            type="button"
        >
            {isDark ? <Sun aria-hidden="true" size={16} /> : <Moon aria-hidden="true" size={16} />}
        </button>
    );
}
