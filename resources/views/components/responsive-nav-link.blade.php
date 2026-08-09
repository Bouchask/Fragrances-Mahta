@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-3 border-l-4 border-accent text-start text-sm font-semibold text-accent bg-accent/5 focus:outline-none transition-smooth'
            : 'block w-full ps-3 pe-4 py-3 border-l-4 border-transparent text-start text-sm font-medium text-muted-foreground hover:text-foreground hover:bg-muted hover:border-border focus:outline-none transition-smooth';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
