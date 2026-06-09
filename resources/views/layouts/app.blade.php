<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Weather Dashboard'))</title>

    {{--
        Tailwind is delivered via the Play CDN so the dashboard renders without
        a front-end build step. A Vite + Tailwind v4 pipeline is already wired
        (resources/css/app.css); for production, run `npm run build` and swap
        this script for @vite(['resources/css/app.css', 'resources/js/app.js']).
    --}}
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="h-full bg-gradient-to-br from-slate-900 via-slate-800 to-sky-900 text-slate-100 antialiased">
    <div class="min-h-full flex flex-col">
        <main class="flex-1 mx-auto w-full max-w-3xl px-4 py-10 sm:py-16">
            @yield('content')
        </main>
        <footer class="py-6 text-center text-xs text-slate-400">
            Weather Dashboard &middot; data by
            <a href="https://weather-ai.co" class="underline hover:text-slate-200">WeatherAI</a>
            &amp; <a href="https://open-meteo.com" class="underline hover:text-slate-200">Open-Meteo</a>
        </footer>
    </div>
</body>
</html>
