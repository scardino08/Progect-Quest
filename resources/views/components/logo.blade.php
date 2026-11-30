{{-- Two lenses of a headset, filled with the lens gradient. --}}
<svg {{ $attributes->merge(['viewBox' => '0 0 40 24', 'aria-hidden' => 'true']) }}>
    <defs>
        <linearGradient id="logo-lens" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#7c5cff" />
            <stop offset=".55" stop-color="#22d3ee" />
            <stop offset="1" stop-color="#f472b6" />
        </linearGradient>
    </defs>
    <rect x="1" y="1" width="38" height="22" rx="11" fill="url(#logo-lens)" />
    <circle cx="12" cy="12" r="6.5" fill="white" fill-opacity=".9" />
    <circle cx="28" cy="12" r="6.5" fill="white" fill-opacity=".9" />
    <circle cx="13.5" cy="10.5" r="2" fill="#7c5cff" fill-opacity=".5" />
    <circle cx="29.5" cy="10.5" r="2" fill="#22d3ee" fill-opacity=".6" />
</svg>
