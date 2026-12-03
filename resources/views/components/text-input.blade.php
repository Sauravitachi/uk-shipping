@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-lg border-gray-200 bg-white px-3.5 py-2.5 text-base sm:text-sm text-[#0F2942] placeholder:text-slate-400 shadow-sm transition focus:border-[#0F2942] focus:ring-2 focus:ring-[#0F2942]/15 disabled:bg-slate-50 disabled:text-slate-500']) }}>
