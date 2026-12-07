@props(['name' => 'empty', 'size' => 128])

<svg {{ $attributes->merge(['class' => 'smart-illustration']) }} width="{{ $size }}" height="{{ (int) round($size * .7) }}" viewBox="0 0 160 112" fill="none" aria-hidden="true" focusable="false">
    <ellipse cx="80" cy="91" rx="57" ry="10" fill="var(--sm-blue-tint)" opacity=".72"/>
    <circle cx="126" cy="27" r="13" fill="var(--sm-sky)" opacity=".65"/>
    <circle cx="34" cy="72" r="7" fill="var(--sm-aqua)" opacity=".72"/>
    @switch($name)
        @case('auth')
            <rect x="48" y="22" width="64" height="66" rx="9" fill="var(--sm-surface)" stroke="var(--sm-blue-outline)" stroke-width="2"/>
            <circle cx="80" cy="45" r="10" fill="var(--sm-blue-tint)" stroke="var(--sm-azure)" stroke-width="2"/>
            <path d="M62 72c2-9 9-14 18-14s16 5 18 14" stroke="var(--sm-royal)" stroke-width="3" stroke-linecap="round"/>
            <circle cx="68" cy="82" r="4" fill="var(--sm-sky)"/><circle cx="80" cy="82" r="4" fill="var(--sm-aqua)"/><circle cx="92" cy="82" r="4" fill="var(--sm-blue)"/>
            @break
        @case('customer')
        @case('onboarding')
            <rect x="44" y="18" width="72" height="72" rx="9" fill="var(--sm-surface)" stroke="var(--sm-blue-outline)" stroke-width="2"/>
            <circle cx="68" cy="43" r="10" fill="var(--sm-blue-tint)" stroke="var(--sm-blue)" stroke-width="2"/>
            <path d="M52 69c2-9 8-14 16-14s14 5 16 14" stroke="var(--sm-royal)" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M92 39h14M92 49h14M92 65h12M92 75h10" stroke="var(--sm-border)" stroke-width="3" stroke-linecap="round"/>
            <circle cx="110" cy="22" r="8" fill="var(--sm-aqua)"/><path d="m106.5 22 2.2 2.2 4.5-5" stroke="var(--sm-royal)" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
            @break
        @case('document')
        @case('verification')
            <path d="M58 17h30l17 17v53a6 6 0 0 1-6 6H58a6 6 0 0 1-6-6V23a6 6 0 0 1 6-6Z" fill="var(--sm-surface)" stroke="var(--sm-blue-outline)" stroke-width="2"/>
            <path d="M88 18v17h16M65 49h26M65 59h22" stroke="var(--sm-azure)" stroke-width="2.5" stroke-linecap="round"/>
            <path d="m71 75 7 7 14-15" stroke="var(--sm-success)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            @break
        @case('ownership')
            <rect x="62" y="18" width="36" height="25" rx="6" fill="var(--sm-surface)" stroke="var(--sm-blue)" stroke-width="2"/>
            <path d="M80 43v15M41 58h78M41 58v11M80 58v11M119 58v11" stroke="var(--sm-graph-edge)" stroke-width="2" stroke-linecap="round"/>
            <circle cx="41" cy="78" r="10" fill="var(--sm-surface)" stroke="var(--sm-aqua)" stroke-width="3"/><circle cx="80" cy="78" r="10" fill="var(--sm-surface)" stroke="var(--sm-azure)" stroke-width="3"/><circle cx="119" cy="78" r="10" fill="var(--sm-surface)" stroke="var(--sm-royal)" stroke-width="3"/>
            <circle cx="80" cy="30" r="4" fill="var(--sm-blue-tint)"/>
            @break
        @case('risk')
            <path d="M48 76a32 32 0 0 1 64 0" stroke="var(--sm-border)" stroke-width="11" stroke-linecap="round"/>
            <path d="M48 76a32 32 0 0 1 46-28" stroke="var(--sm-azure)" stroke-width="11" stroke-linecap="round"/>
            <path d="m80 73 20-22" stroke="var(--sm-royal)" stroke-width="4" stroke-linecap="round"/><circle cx="80" cy="73" r="5" fill="var(--sm-royal)"/>
            <path d="M55 84h50" stroke="var(--sm-blue-outline)" stroke-width="3" stroke-linecap="round"/>
            @break
        @case('edd')
            <rect x="48" y="19" width="64" height="73" rx="8" fill="var(--sm-surface)" stroke="var(--sm-blue-outline)" stroke-width="2"/>
            <path d="m60 39 3 3 6-7M75 39h24M60 55l3 3 6-7M75 55h20M60 71l3 3 6-7M75 71h17" stroke="var(--sm-blue)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="106" cy="79" r="13" fill="var(--sm-blue-tint)" stroke="var(--sm-royal)" stroke-width="2.5"/><path d="m115 89 9 9" stroke="var(--sm-royal)" stroke-width="3.5" stroke-linecap="round"/>
            @break
        @case('screening')
            <rect x="45" y="25" width="65" height="13" rx="5" fill="var(--sm-surface)" stroke="var(--sm-border)" stroke-width="2"/>
            <rect x="45" y="45" width="65" height="13" rx="5" fill="var(--sm-surface)" stroke="var(--sm-border)" stroke-width="2"/>
            <rect x="45" y="65" width="45" height="13" rx="5" fill="var(--sm-surface)" stroke="var(--sm-border)" stroke-width="2"/>
            <circle cx="97" cy="68" r="16" fill="var(--sm-blue-tint)" stroke="var(--sm-blue)" stroke-width="3"/><path d="m108 80 10 10" stroke="var(--sm-royal)" stroke-width="4" stroke-linecap="round"/>
            <circle cx="53" cy="31.5" r="2.5" fill="var(--sm-aqua)"/><circle cx="53" cy="51.5" r="2.5" fill="var(--sm-azure)"/>
            @break
        @case('investigation')
            <path d="m56 48 21-16 25 13M56 52l20 25 26-25" stroke="var(--sm-graph-edge)" stroke-width="2"/>
            <circle cx="54" cy="50" r="11" fill="var(--sm-surface)" stroke="var(--sm-blue)" stroke-width="3"/><circle cx="80" cy="29" r="10" fill="var(--sm-surface)" stroke="var(--sm-aqua)" stroke-width="3"/><circle cx="105" cy="48" r="11" fill="var(--sm-surface)" stroke="var(--sm-royal)" stroke-width="3"/><circle cx="80" cy="81" r="11" fill="var(--sm-surface)" stroke="var(--sm-azure)" stroke-width="3"/>
            <path d="m100 83 10 10" stroke="var(--sm-royal)" stroke-width="3" stroke-linecap="round"/>
            @break
        @case('governance')
            <path d="M45 28a7 7 0 0 1 7-7h29v64H52a7 7 0 0 0-7 7V28ZM115 28a7 7 0 0 0-7-7H79v64h29a7 7 0 0 1 7 7V28Z" fill="var(--sm-surface)" stroke="var(--sm-blue-outline)" stroke-width="2" stroke-linejoin="round"/>
            <path d="M55 36h16M55 46h16M89 36h16M89 46h16" stroke="var(--sm-azure)" stroke-width="2.5" stroke-linecap="round"/>
            <path d="m87 67 6 6 12-13" stroke="var(--sm-success)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            @break
        @case('error')
            <path d="m80 18 39 68H41l39-68Z" fill="var(--sm-surface)" stroke="var(--sm-critical)" stroke-width="3" stroke-linejoin="round"/>
            <path d="M80 42v20M80 73h.01" stroke="var(--sm-critical)" stroke-width="4" stroke-linecap="round"/>
            @break
        @case('loading')
            <circle cx="57" cy="56" r="9" fill="var(--sm-sky)"/><circle cx="80" cy="56" r="9" fill="var(--sm-aqua)"/><circle cx="103" cy="56" r="9" fill="var(--sm-blue)"/>
            <path d="M56 80h48" stroke="var(--sm-blue-outline)" stroke-width="3" stroke-linecap="round"/>
            @break
        @default
            <path d="M42 44h29l8 9h38v29a7 7 0 0 1-7 7H49a7 7 0 0 1-7-7V44Z" fill="var(--sm-surface)" stroke="var(--sm-blue-outline)" stroke-width="2.5" stroke-linejoin="round"/>
            <path d="M43 57h73" stroke="var(--sm-blue-tint)" stroke-width="5"/>
            <circle cx="80" cy="72" r="5" fill="var(--sm-azure)"/><circle cx="96" cy="72" r="5" fill="var(--sm-blue)"/>
    @endswitch
</svg>
