<nav class="flex items-center justify-end gap-2">
    @auth
        <a
            href="{{ url('/dashboard') }}"
            wire:navigate
            class="inline-flex items-center rounded-md bg-[#13294B] px-3.5 py-2 text-sm font-medium text-white transition hover:bg-[#0E1E38] focus:outline-none focus:ring-2 focus:ring-[#13294B] focus:ring-offset-2"
        >
            Dashboard
        </a>
    @else
        <a
            href="{{ route('login') }}"
            wire:navigate
            class="rounded-md px-3.5 py-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-100 hover:text-neutral-950 focus:outline-none focus:ring-2 focus:ring-[#13294B]"
        >
            Log in
        </a>

        @if (Route::has('register'))
            <a
                href="{{ route('register') }}"
                wire:navigate
                class="inline-flex items-center rounded-md bg-[#13294B] px-3.5 py-2 text-sm font-medium text-white transition hover:bg-[#0E1E38] focus:outline-none focus:ring-2 focus:ring-[#13294B] focus:ring-offset-2"
            >
                Open account
            </a>
        @endif
    @endauth
</nav>
