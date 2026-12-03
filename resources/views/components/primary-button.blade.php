<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-[#E85D3F] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#D1482B] focus:outline-none focus:ring-2 focus:ring-[#E85D3F] focus:ring-offset-2 active:bg-[#B83B20] disabled:opacity-50']) }}>
    {{ $slot }}
</button>
