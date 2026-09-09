@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'kolom-isian']) }}>
    {{ $slot }}
</select>
