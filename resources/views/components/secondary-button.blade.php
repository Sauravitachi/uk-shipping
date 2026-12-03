<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-[#0F2942] shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-[#0F2942]/20 focus:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
