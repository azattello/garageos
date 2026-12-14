<!DOCTYPE html>
<html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/png" href="/images/garageos-logo-light.png">
        <title inertia>GarageOS</title>
        <script>
            (() => {
                const root = document.documentElement;
                try {
                    const theme = window.localStorage.getItem('garageos-theme');
                    const isDark = theme !== 'light';
                    root.classList.toggle('dark', isDark);
                    root.style.colorScheme = isDark ? 'dark' : 'light';
                } catch {
                    root.classList.add('dark');
                    root.style.colorScheme = 'dark';
                }
            })();
        </script>
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>