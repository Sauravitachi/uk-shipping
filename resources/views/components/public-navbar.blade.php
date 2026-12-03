<header class="sticky top-0 z-40 border-b border-gray-200 bg-white/95 backdrop-blur-sm">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-8">
            <a href="{{ url('/') }}" wire:navigate class="inline-flex items-center gap-2.5 text-[#0F2942]">
                <x-application-logo class="h-8 w-8" />
                <div class="leading-none">
                    <span class="font-display text-lg font-bold tracking-tight block">Freightline</span>
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-[#475569] block">Carriers</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-[#475569]">
                <a href="{{ route('quotes') }}" wire:navigate class="hover:text-[#0F2942] transition {{ request()->routeIs('quotes') ? 'text-[#0F2942] font-semibold' : '' }}">
                    Book Consignment
                </a>
                <a href="{{ route('track.index') }}" wire:navigate class="hover:text-[#0F2942] transition {{ request()->routeIs('track.*') ? 'text-[#0F2942] font-semibold' : '' }}">
                    Live Tracking
                </a>
                <a href="{{ url('/#services') }}" class="hover:text-[#0F2942] transition">
                    Air &amp; Road Freight
                </a>
            </nav>
        </div>

        <div class="flex items-center gap-2.5">
            @auth
                <a
                    href="{{ route('dashboard') }}"
                    wire:navigate
                    class="inline-flex items-center rounded-lg bg-[#0F2942] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163859] focus:outline-none focus:ring-2 focus:ring-[#0F2942] focus:ring-offset-2"
                >
                    My Shipments
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    wire:navigate
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold text-[#0F2942] transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-[#0F2942]/20"
                >
                    Sign In
                </a>

                @if (Route::has('register'))
                    <a
                        href="{{ route('register') }}"
                        wire:navigate
                        class="inline-flex items-center rounded-lg bg-[#E85D3F] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D1482B] focus:outline-none focus:ring-2 focus:ring-[#E85D3F] focus:ring-offset-2"
                    >
                        Get Started
                    </a>
                @endif
            @endauth
        </div>
    </div>
</header>
