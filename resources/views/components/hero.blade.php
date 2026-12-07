@props(['libelle', 'valeur', 'unite' => null, 'pastilles' => []])
{{-- Bandeau d'accueil du tableau de bord : grand chiffre, pastilles, motif en rayon de miel. --}}
<section {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-3xl bg-gradient-to-br from-forest-2 via-forest to-propolis p-6 text-white shadow-lg sm:p-8']) }}>
    <svg class="pointer-events-none absolute -right-6 -top-6 h-64 w-64 text-miel opacity-20" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        @foreach ([[30, 20], [60, 20], [90, 20], [15, 46], [45, 46], [75, 46], [105, 46], [30, 72], [60, 72], [90, 72]] as [$x, $y])
            <path d="M{{ $x }} {{ $y - 15 }}l13 7.5v15L{{ $x }} {{ $y + 15 }}l-13-7.5v-15z"/>
        @endforeach
    </svg>

    <p class="relative text-sm text-miel-clair">{{ $libelle }}</p>
    <p class="relative mt-1 font-display text-6xl font-extrabold leading-none sm:text-7xl">{{ $valeur }}<span class="ml-2 text-2xl font-semibold text-miel-clair">{{ $unite }}</span></p>

    <div class="relative mt-5 flex flex-wrap gap-2">
        @foreach ($pastilles as [$texte, $nombre, $lien])
            <a href="{{ $lien }}" class="rounded-full bg-white/10 px-4 py-1.5 text-sm ring-1 ring-white/20 transition hover:bg-white/20">
                <span class="font-bold text-miel-clair">{{ $nombre }}</span> {{ $texte }}
            </a>
        @endforeach
    </div>

    @if (isset($slot) && $slot->isNotEmpty())
        <div class="relative mt-5">{{ $slot }}</div>
    @endif
</section>
