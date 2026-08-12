<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0B3948">

        {{-- this is a light-only interface, and `color-scheme: light` says so to
             the browser: without it a phone or desktop in dark mode repaints form
             controls, the select dropdown and autofilled fields with its own dark
             chrome, which puts light text back inside our white fields. --}}
        <meta name="color-scheme" content="light">

        {{-- the page background matches --color-background in app.css. no dark
             variant: the interface never renders dark, see the note there. --}}
        <style>
            html {
                background-color: #ffffff;
                color-scheme: light;
            }
        </style>

        {{-- site icon: the kabupaten berau emblem. the svg is the primary icon;
             the png/ico files are flattened from that same svg for browsers that
             cannot use an svg icon, and favicon.ico must exist because browsers
             request it at the site root on their own. see public/images/README.md
             for how to regenerate them. --}}

        {{-- no svg favicon: the source emblem svg is a 4.5MB traced vector, and a
             browser that prefers the svg icon would download all of it for a 16px
             favicon. the flattened pngs below are a few KB and cover every case. --}}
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
