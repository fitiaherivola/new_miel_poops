@props(['nom'])
{{-- Pictogrammes de navigation (traits simples, couleur du texte). --}}
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'h-6 w-6']) }}>
    @switch($nom)
        @case('accueil') <path d="M3 11l9-7 9 7M5 10v10h5v-6h4v6h5V10"/> @break
        @case('ruche') <path d="M4 10l8-6 8 6M6 10h12v4H6zM6 14h12v4H6zM10 17h4M7 18v3M17 18v3"/> @break
        @case('feuille') <path d="M5 19c0-8 5-13 14-14 0 9-5 14-13 14M5 19c2-4 5-7 9-9"/> @break
        @case('panier') <path d="M3 8h18l-2 11H5zM8 8l3-5M16 8l-3-5"/> @break
        @case('graphique') <path d="M4 20V4M4 20h16M8 16v-4M12 16V8M16 16v-6"/> @break
        @case('equipe') <circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6M16 5a3 3 0 010 6M18 14c2 .8 3 3 3 6"/> @break
        @case('batiment') <path d="M4 21V5l8-2 8 2v16M9 9h2M13 9h2M9 13h2M13 13h2M10 21v-4h4v4"/> @break
        @case('menu') <path d="M4 7h16M4 12h16M4 17h16"/> @break
    @endswitch
</svg>
