@props([
    'variant' => 'default',
    'alt' => null,
])
@php
    $source = $variant === 'dark' ? config('branding.logo_dark') : config('branding.logo');
    $label = $alt ?: 'Logotipo de '.config('branding.legal_name');
@endphp
<img src="{{ asset($source) }}" alt="{{ $label }}" {{ $attributes->merge(['class' => 'brand-logo']) }}>
