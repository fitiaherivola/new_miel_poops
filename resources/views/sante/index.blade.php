<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display font-extrabold text-2xl text-forest">Suivi sanitaire</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-flash />

            @if ($bloques->isNotEmpty())
                <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-semibold">Récolte interdite sur {{ $bloques->count() }} rucher(s) (délai d'attente en cours) :</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($bloques as $t)
                            <li>{{ $t->rucher->nom }} : jusqu'au {{ $t->fin_delai->format('d/m/Y') }} ({{ $t->produit->nom }})</li>
                        @endforeach
                    </ul>
                </div>
            @else
                <p class="rounded-xl bg-lichen/40 p-4 text-sm text-forest">Aucun rucher en délai d'attente : les récoltes sont possibles partout.</p>
            @endif

            <form method="GET" class="flex flex-wrap items-end gap-4 rounded-xl bg-white p-4 shadow-sm">
                <div>
                    <x-input-label for="rucher_id" value="Rucher" />
                    <select id="rucher_id" name="rucher_id" class="mt-1 block border-gray-300 rounded-md shadow-sm">
                        <option value="">Tous</option>
                        @foreach ($ruchers as $r)
                            <option value="{{ $r->id }}" @selected($rucherId === $r->id)>{{ $r->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="en_cours" value="1" @checked($enCours) class="rounded border-gray-300"> Délai en cours seulement</label>
                <x-primary-button>Filtrer</x-primary-button>
            </form>

            <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Rucher</th><th class="px-4 py-3">Produit</th><th class="px-4 py-3 text-right">Quantité</th><th class="px-4 py-3">Fin du délai</th><th class="px-4 py-3">Par</th><th class="px-4 py-3">État</th></tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($traitements as $t)
                            <tr>
                                <td class="px-4 py-3">{{ $t->date_traitement->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ $t->rucher->nom }}@if ($t->ruche) <span class="text-gray-500">· {{ $t->ruche->code }}</span>@endif</td>
                                <td class="px-4 py-3">{{ $t->produit->nom }}</td>
                                <td class="px-4 py-3 text-right">{{ rtrim(rtrim((string) $t->quantite, '0'), '.') }}</td>
                                <td class="px-4 py-3">{{ $t->fin_delai->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ $t->activite?->user?->name }}</td>
                                <td class="px-4 py-3">@if ($t->estEnCours()) <span class="text-red-600 font-semibold">Délai en cours</span> @else Terminé @endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Aucun traitement enregistré. Ils apparaissent quand une « Intervention sanitaire » consomme un produit ayant un délai d'attente.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $traitements->links() }}
        </div>
    </div>
</x-app-layout>
