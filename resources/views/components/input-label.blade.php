@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-bps-text']) }}>
    {{ $value ?? $slot }}
</label>
