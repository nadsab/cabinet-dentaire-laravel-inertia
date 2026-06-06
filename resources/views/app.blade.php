<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <title inertia>{{ config('app.name', 'Cabinet Dentaire') }}</title>
        <script>
            (() => {
                try {
                    const supported = ["fr", "en", "ar"];
                    const cookieLocale = document.cookie
                        .split("; ")
                        .find((row) => row.startsWith("cabinet-language="))
                        ?.split("=")[1];
                    const storedLocale = localStorage.getItem("cabinet-language");
                    const locale = supported.includes(storedLocale)
                        ? storedLocale
                        : supported.includes(cookieLocale)
                            ? cookieLocale
                            : "{{ app()->getLocale() }}";
                    const theme = localStorage.getItem("cabinet-theme") || "light";

                    document.documentElement.lang = supported.includes(locale) ? locale : "fr";
                    document.documentElement.dir = document.documentElement.lang === "ar" ? "rtl" : "ltr";
                    document.documentElement.dataset.theme = theme === "dark" ? "dark" : "light";
                } catch (error) {
                    document.documentElement.dataset.theme = "light";
                }
            })();
        </script>
        @viteReactRefresh
        @vite('resources/js/app.js')
        @inertiaHead
    </head>
    <body class="min-h-screen bg-slate-50">
        @inertia
    </body>
</html>
