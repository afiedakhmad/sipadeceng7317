@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-bps-green']) }}>
        {{ $status }}
    </div>
@endif
