@props(['disabled' => false])

<textarea @disabled($disabled) {{ $attributes->merge(['class' => 'kolom-isian']) }}>{{ $slot }}</textarea>
