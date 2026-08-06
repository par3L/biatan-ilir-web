<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0B3948">

        {{-- inline script: applies the stored or system theme before first paint, so the page never flashes the wrong one --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- inline style: sets the page background from the theme in app.css, matching the script above --}}
        <style>
            html {
                background-color: #ffffff;
            }

            html.dark {
                background-color: #08222b;
            }
        </style>

        {{-- site icon: the kabupaten berau emblem. the svg is the primary icon;
             the png/ico files are flattened from that same svg for browsers that
             cannot use an svg icon, and favicon.ico must exist because browsers
             request it at the site root on their own. see public/images/README.md
             for how to regenerate them. --}}
        <link rel="icon" href="/logo_berau.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon-32.png" type="image/png" sizes="32x32">
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        {{-- preload the two faces that render above the fold; the rest load on demand. --}}
        <link rel="preload" href="/fonts/inter-400-latin.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/fonts/plus-jakarta-sans-700-latin.woff2" as="font" type="font/woff2" crossorigin>

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
