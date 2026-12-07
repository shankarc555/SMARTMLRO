@props(['size' => 44])
<svg {{ $attributes->merge(['class' => 'brand-mark']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 44 44" role="img" aria-label="SmartMLRO">
    <circle cx="13" cy="13" r="7" fill="var(--sm-sky)"/>
    <circle cx="30" cy="13" r="7" fill="var(--sm-aqua)"/>
    <circle cx="8" cy="30" r="7" fill="var(--sm-azure)"/>
    <circle cx="22" cy="30" r="7" fill="var(--sm-blue)"/>
    <circle cx="36" cy="30" r="7" fill="var(--sm-royal)"/>
</svg>
