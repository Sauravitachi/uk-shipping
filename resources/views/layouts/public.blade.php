<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Freightline Carriers') . ' — Time-Critical UK & European Logistics' }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:500,600,700,800|inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#FAF9F6] text-[#0F2942] selection:bg-[#E85D3F] selection:text-white">
        <div class="min-h-screen flex flex-col">
            <x-public-navbar />

            <main class="flex-1">
                {{ $slot }}
            </main>

            <footer class="border-t border-gray-200 bg-white mt-auto">
                <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 text-xs text-[#475569] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <span class="font-display font-bold text-[#0F2942]">Freightline Carriers</span>
                        <span>•</span>
                        <span>Warwick, UK • 24/7/365 Operations ({{ config('app.timezone') }})</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-6">
                        <a href="{{ route('quotes') }}" wire:navigate class="hover:text-[#0F2942] transition">Compare Quotes</a>
                        <a href="{{ route('track.index') }}" wire:navigate class="hover:text-[#0F2942] transition">Track Parcel</a>
                        <a href="{{ url('/up') }}" class="hover:text-[#0F2942] transition">System Status</a>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
