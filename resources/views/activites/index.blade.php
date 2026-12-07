<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Activités</h2>
            @can('create', \App\Models\Activite::class)
                <a href="{{ route('activites.create') }}"><x-primary-button type="button">Nouvelle activité</x-primary-button></a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash />

            <form method="GET" class="mb-4 flex flex-wrap items-end gap-3 bg-white p-4 shadow-sm sm:rounded-lg">
                <div>
                    <x-input-label for="type" value="Type" />
                    <select id="type" name="type" class="mt-1 border-gray-300 rounded-md shadow-sm">
                        <option value="">Tous</option>
                        @foreach (\App\Enums\TypeActivite::cases() as $t)
                            <option value="{{ $t->value }}" @selected($type === $t)>{{ $t->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="rucher_id" value="Rucher" />
                    <select id="rucher_id" name="rucher_id" class="mt-1 border-gray-300 rounded-md shadow-sm">
                        <option value="">Tous</option>
                        @foreach ($ruchers as $r)
                            <option value="{{ $r->id }}" @selected($rucherId === $r->id)>{{ $r->nom }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="campagne_id" value="Campagne" />
                    <select id="campagne_id" name="campagne_id" class="mt-1 border-gray-300 rounded-md shadow-sm">
                        <option value="">Toutes</option>
                        @foreach ($campagnes as $c)
                            <option value="{{ $c->id }}" @selected($campagneId === $c->id)>{{ $c->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="user_id" value="Auteur" />
                    <select id="user_id" name="user_id" class="mt-1 border-gray-300 rounded-md shadow-sm">
                        <option value="">Tous</option>
                        @foreach ($utilisateurs as $u)
                            <option value="{{ $u->id }}" @selected($userId === $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="du" value="Du" />
                    <input id="du" type="date" name="du" value="{{ request('du') }}" class="mt-1 border-gray-300 rounded-md shadow-sm">
                </div>
                <div>
                    <x-input-label for="au" value="Au" />
                    <input id="au" type="date" name="au" value="{{ request('au') }}" class="mt-1 border-gray-300 rounded-md shadow-sm">
                </div>
                <div>
                    <x-input-label for="q" value="Recherche" />
                    <input id="q" type="search" name="q" value="{{ $q }}" placeholder="description, état constaté" class="mt-1 border-gray-300 rounded-md shadow-sm">
                </div>
                <div>
                    <x-input-label for="tri" value="Tri" />
                    <select id="tri" name="tri" class="mt-1 border-gray-300 rounded-md shadow-sm">
                        <option value="date" @selected($tri === 'date')>Date</option>
                        <option value="type" @selected($tri === 'type')>Type</option>
                        <option value="rucher" @selected($tri === 'rucher')>Rucher</option>
                    </select>
                    <select name="sens" class="mt-1 border-gray-300 rounded-md shadow-sm" aria-label="Sens du tri">
                        <option value="desc" @selected($sens === 'desc')>Décroissant</option>
                        <option value="asc" @selected($sens === 'asc')>Croissant</option>
                    </select>
                </div>
                <x-primary-button>Filtrer</x-primary-button>
                <a href="{{ route('activites.index') }}" class="text-sm text-gray-500 underline self-center">Réinitialiser</a>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Rucher</th>
                            <th class="px-4 py-3">Ruche</th>
                            <th class="px-4 py-3">Campagne</th>
                            <th class="px-4 py-3">Détail</th>
                            <th class="px-4 py-3">Auteur</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($activites as $activite)
                            <tr>
                                <td class="px-4 py-3">{{ $activite->date_activite->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ $activite->type->label() }}</td>
                                <td class="px-4 py-3">{{ $activite->rucher?->nom ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $activite->ruche?->code ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $activite->campagne?->code ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ \Illuminate\Support\Str::limit($activite->description, 50) ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $activite->user?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a class="text-indigo-600 hover:underline" href="{{ route('activites.show', $activite) }}">Voir</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Aucune activité trouvée.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $activites->links() }}</div>
        </div>
    </div>
</x-app-layout>
