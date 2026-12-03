<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Freightline Carriers') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:500,600,700,800|inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#0F2942] antialiased bg-[#FAF9F6] selection:bg-[#E85D3F] selection:text-white">
        <div class="min-h-screen flex flex-col justify-between px-4 py-8 sm:px-6">
            <div class="mx-auto w-full max-w-[440px] flex items-center justify-between">
                <a href="/" wire:navigate class="inline-flex items-center gap-2.5 text-[#0F2942] hover:opacity-85 transition">
                    <x-application-logo class="h-8 w-8" />
                    <span class="font-display text-lg font-bold tracking-tight">Freightline Carriers</span>
                </a>

                <a href="/" wire:navigate class="text-xs font-medium text-[#475569] hover:text-[#0F2942] transition">
                    ← Back to quotes
                </a>
            </div>

            <main class="mx-auto w-full max-w-[440px] my-8">
                <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-sm">
                    {{ $slot }}
                </div>
            </main>

            <footer class="mx-auto w-full max-w-[440px] flex items-center justify-between text-xs text-[#475569]">
                <span>&copy; {{ date('Y') }} Freightline Carriers Ltd</span>
                <div class="flex items-center gap-4">
                    <span>{{ config('app.timezone') }}</span>
                    <a href="{{ url('/up') }}" class="hover:text-[#0F2942] transition">Status</a>
                </div>
            </footer>
        </div>
    </body>
</html>
