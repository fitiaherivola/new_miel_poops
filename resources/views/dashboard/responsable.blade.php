<x-tableau titre="Pilotage de l'exploitation">
    @if ($bloques->isNotEmpty())
        <a href="{{ route('sante.index', ['en_cours' => 1]) }}" class="block rounded-xl bg-red-50 p-4 text-sm text-red-800">
            Récolte interdite (délai d'attente après traitement) : {{ $bloques->map(fn ($t) => $t->rucher->nom.' jusqu\'au '.$t->fin_delai->format('d/m'))->join(', ') }}
        </a>
    @endif

    @php($h = $chiffres[2])
    <x-hero :libelle="$h[0]" :valeur="$h[1]" :pastilles="[[$chiffres[0][0], $chiffres[0][1], $chiffres[0][2]], [$chiffres[1][0], $chiffres[1][1], $chiffres[1][2]], [$chiffres[3][0], $chiffres[3][1], $chiffres[3][2]], ['stock(s) critique(s)', $critiques->count(), route('produits.index')]]" />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        @foreach (['recettes' => 'Recettes', 'depenses' => 'Dépenses', 'marge' => 'Marge simplifiée'] as $cle => $libelle)
            <x-chiffre :libelle="$libelle" :valeur="number_format((float) $bilan[$cle], 0, ',', ' ').' Ar'" />
        @endforeach
    </div>

    @if ($meteoRuchers->isNotEmpty())
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ($meteoRuchers as $r)
                <x-meteo :rucher="$r" />
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-graphique class="lg:col-span-2" titre="Recettes et dépenses par mois" type="line" :labels="$finances['labels']" :series="$finances['series']" />
        <x-graphique titre="Répartition des dépenses" type="doughnut" :labels="$depenses['labels']" :series="$depenses['series']" />
        <x-graphique class="lg:col-span-3" titre="Récoltes par mois" type="bar" :labels="$recoltes['labels']" :series="$recoltes['series']" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-display font-bold text-forest">Campagnes en cours</h3>
            <ul class="mt-3 divide-y divide-gray-100 text-sm">
                @forelse ($campagnes as $campagne)
                    <li class="flex justify-between gap-3 py-2">
                        <a class="font-medium hover:underline" href="{{ route('campagnes.show', $campagne) }}">{{ $campagne->nom }}</a>
                        <span class="text-right text-gray-500">{{ $campagne->rucher?->nom }} · fin le {{ $campagne->date_fin_prevue->format('d/m/Y') }}</span>
                    </li>
                @empty
                    <li class="py-2 text-gray-500">Aucune campagne en cours.</li>
                @endforelse
            </ul>
        </section>
        <x-stocks-critiques :produits="$critiques" />
    </div>
</x-tableau>
