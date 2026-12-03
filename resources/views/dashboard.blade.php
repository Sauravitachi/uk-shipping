<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-xl text-[#0F2942] leading-tight">
                    {{ __('Freightline Dispatch Console') }}
                </h2>
                <p class="mt-0.5 text-xs text-[#475569]">
                    {{ __("You're logged in!") }} • Timezone: {{ config('app.timezone') }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                @if (auth()->user()->is_admin)
                    <a href="{{ url('/horizon') }}" class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-[#0F2942] hover:bg-slate-50 transition">
                        Horizon Queues
                    </a>
                @endif

                <a href="{{ route('quotes') }}" wire:navigate class="inline-flex items-center rounded-lg bg-[#E85D3F] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D1482B]">
                    Book Consignment →
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <livewire:dashboard-shipments />
        </div>
    </div>
</x-app-layout>
