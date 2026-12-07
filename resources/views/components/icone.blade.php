@props(['nom'])
{{-- Icônes apicoles originales (SVG en ligne : aucune image à télécharger, légères pour les vieux téléphones). --}}
@php
    $encre = '#3B2412';
    $miel = '#F4A100';
    $clair = '#FFC94D';
    $creme = '#FFF8E1';
@endphp
<svg viewBox="0 0 64 64" fill="none" stroke="{{ $encre }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'h-12 w-12']) }}>
    @switch($nom)
        @case('abeille')
            <path d="M28 14c-2-5-6-6-8-5M36 14c2-5 6-6 8-5"/>
            <ellipse cx="19" cy="30" rx="11" ry="7" transform="rotate(-25 19 30)" fill="{{ $creme }}"/>
            <ellipse cx="45" cy="30" rx="11" ry="7" transform="rotate(25 45 30)" fill="{{ $creme }}"/>
            <ellipse cx="32" cy="38" rx="9" ry="15" fill="{{ $clair }}"/>
            <path d="M24 34h16M23.5 41h17M25 48h14"/>
            <circle cx="32" cy="20" r="5.5" fill="{{ $miel }}"/>
            <path d="M32 53v6"/>
            @break
        @case('rayon')
            <path d="M23 8l9.5 5.5v11L23 30l-9.5-5.5v-11z" fill="{{ $clair }}"/>
            <path d="M42 8l9.5 5.5v11L42 30l-9.5-5.5v-11z" fill="{{ $miel }}"/>
            <path d="M23 30l9.5 5.5v11L23 52l-9.5-5.5v-11z" fill="{{ $miel }}"/>
            <path d="M42 30l9.5 5.5v11L42 52l-9.5-5.5v-11z" fill="{{ $clair }}"/>
            <path d="M32.5 19l9.5 5.5v11L32.5 41l-9.5-5.5v-11z" fill="{{ $creme }}" transform="translate(0 0)"/>
            @break
        @case('ruche')
            <path d="M8 26L32 9l24 17z" fill="{{ $miel }}"/>
            <rect x="13" y="26" width="38" height="11" fill="{{ $clair }}"/>
            <rect x="13" y="37" width="38" height="11" fill="{{ $creme }}"/>
            <rect x="13" y="48" width="38" height="8" fill="{{ $clair }}"/>
            <rect x="27" y="49.5" width="10" height="4" rx="1.5" fill="{{ $encre }}"/>
            <path d="M16 56v4M48 56v4"/>
            @break
        @case('pot')
            <rect x="19" y="8" width="26" height="8" rx="2" fill="{{ $creme }}"/>
            <path d="M21 16h22c5 0 8 3 8 8v24c0 7-5 11-11 11H24c-6 0-11-4-11-11V24c0-5 3-8 8-8z" fill="{{ $creme }}"/>
            <path d="M13 31h38v17c0 7-5 11-11 11H24c-6 0-11-4-11-11z" fill="{{ $miel }}"/>
            <path d="M20 38v8" stroke="{{ $creme }}"/>
            @break
        @case('goutte')
            <path d="M32 7C32 7 15 27 15 39a17 17 0 0034 0C49 27 32 7 32 7z" fill="{{ $miel }}"/>
            <path d="M24 40a8 8 0 004 7" stroke="{{ $creme }}"/>
            @break
        @case('fleur')
            @foreach ([0, 60, 120, 180, 240, 300] as $angle)
                <ellipse cx="32" cy="17" rx="6.5" ry="9" transform="rotate({{ $angle }} 32 32)" fill="{{ $angle % 120 === 0 ? $miel : $clair }}"/>
            @endforeach
            <circle cx="32" cy="32" r="6" fill="{{ $creme }}"/>
            @break
        @case('thermometre')
            <path d="M27 14a5 5 0 0110 0v22.5a10 10 0 11-10 0z" fill="{{ $creme }}"/>
            <circle cx="32" cy="46" r="5" fill="{{ $miel }}"/>
            <path d="M32 40V20" stroke="{{ $miel }}" stroke-width="3.5"/>
            @break
    @endswitch
</svg>
