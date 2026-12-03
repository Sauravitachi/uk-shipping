<x-public-layout title="Freightline Carriers — Time-Critical UK & European Logistics">
    <!-- Hero Section -->
    <section class="py-12 sm:py-20">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
                <!-- Left Copy -->
                <div class="lg:col-span-6 space-y-6">
                    <h1 class="font-display text-4xl font-extrabold tracking-tight text-[#0F2942] sm:text-5xl lg:leading-[1.1]">
                        Time-critical logistics on time, every time
                    </h1>

                    <p class="max-w-lg text-base leading-relaxed text-[#475569] sm:text-lg">
                        From urgent dedicated UK road vans to European express logistics and global air freight charters, Freightline Carriers keeps your supply chain moving 24/7/365.
                    </p>

                    <ul class="flex flex-wrap gap-x-6 gap-y-2.5 pt-2 text-sm font-medium text-[#0F2942]">
                        <li class="inline-flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#CCFBF1] text-[#0D9488]">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                            15-min response guarantee
                        </li>
                        <li class="inline-flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#CCFBF1] text-[#0D9488]">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                            2-hour UK collection
                        </li>
                        <li class="inline-flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#CCFBF1] text-[#0D9488]">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                            Live UK &amp; EU tracking
                        </li>
                    </ul>
                </div>

                <!-- Right Instant Quote Card -->
                <div class="lg:col-span-6">
                    <livewire:quote-hero />
                </div>
            </div>
        </div>
    </section>

    <!-- Freightline Carriers Service Divisions -->
    <section id="services" class="border-t border-gray-200 bg-white py-14 sm:py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div class="max-w-xl">
                    <h2 class="font-display text-2xl font-bold text-[#0F2942]">
                        Urgent UK road, European logistics &amp; air freight
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-[#475569]">
                        Headquartered in Warwick, our 24/7 operations desk dispatches across a 1,000+ vehicle European network with full customs clearance support.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('track.index') }}" wire:navigate class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-[#0F2942] shadow-sm transition hover:bg-slate-50">
                        Track Consignment
                    </a>
                    <a href="{{ route('register') }}" wire:navigate class="inline-flex items-center rounded-lg bg-[#0F2942] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163859]">
                        Open Dispatch Account
                    </a>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-[#FAF9F6] p-6">
                    <h3 class="font-display text-base font-bold text-[#0F2942]">Time-Critical Road Freight</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[#475569]">
                        Dedicated vans and express vehicles moving within 2 hours across the UK and Europe to prevent production line stoppages.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-[#FAF9F6] p-6">
                    <h3 class="font-display text-base font-bold text-[#0F2942]">Air Freight &amp; On-Board Courier</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[#475569]">
                        Tailored air charters and dedicated hand-carry On-Board Couriers (OBC) for urgent, mission-critical components worldwide.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 bg-[#FAF9F6] p-6">
                    <h3 class="font-display text-base font-bold text-[#0F2942]">Customs &amp; 24/7 Operations</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[#475569]">
                        Seamless UK–NI and European border clearance backed by round-the-clock monitoring and instant PDF dispatch labels.
                    </p>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
