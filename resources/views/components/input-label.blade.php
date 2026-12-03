@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-[#0F2942]']) }}>
    {{ $value ?? $slot }}
</label>
