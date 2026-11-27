<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'light') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "light" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <meta name="theme-color" content="#cd46bb">

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            @isset($seo)
                {{-- SEO e prévia de compartilhamento no HTML do servidor (ver App\Support\Seo) --}}
                <title>{{ $seo->fullTitle() }}</title>
                @if ($seo->description)
                    <meta name="description" content="{{ $seo->description }}">
                @endif
                @unless ($seo->index)
                    <meta name="robots" content="noindex">
                @endunless
                <link rel="canonical" href="{{ $seo->canonical() }}">
                <meta property="og:site_name" content="{{ config('app.name') }}">
                <meta property="og:locale" content="pt_BR">
                <meta property="og:type" content="{{ $seo->type }}">
                <meta property="og:title" content="{{ $seo->title }}">
                <meta property="og:url" content="{{ $seo->canonical() }}">
                @if ($seo->description)
                    <meta property="og:description" content="{{ $seo->description }}">
                @endif
                @if ($seo->image)
                    <meta property="og:image" content="{{ $seo->image }}">
                    <meta name="twitter:card" content="summary_large_image">
                @else
                    <meta name="twitter:card" content="summary">
                @endif
            @else
                <title>{{ config('app.name', 'Yppy Productions') }}</title>
            @endisset
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
