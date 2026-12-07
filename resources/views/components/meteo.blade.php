@props(['rucher'])
{{-- Météo du rucher, chargée après l'affichage de la page (Open-Meteo, gratuit). --}}
<section x-data="{ d: null, ok: false, fini: false }"
         x-init="fetch('{{ route('ruchers.meteo', $rucher) }}', { headers: { Accept: 'application/json' } }).then(r => r.json()).then(j => { d = j; ok = j.disponible; fini = true }).catch(() => { fini = true })"
         {{ $attributes->merge(['class' => 'rounded-xl bg-white p-5 shadow-sm']) }}>
    <h3 class="font-display font-bold text-forest">Météo · {{ $rucher->nom }}</h3>

    <p x-show="!fini" class="mt-2 text-sm text-gray-500">Chargement de la météo…</p>
    <p x-show="fini && !ok" x-text="d ? d.raison : 'Météo indisponible.'" class="mt-2 text-sm text-gray-500"></p>

    <div x-show="ok" x-cloak class="mt-3">
        <div class="flex items-end gap-4">
            <p class="text-4xl font-extrabold text-forest"><span x-text="ok ? Math.round(d.temperature) : ''"></span>°C</p>
            <p class="text-sm text-gray-600">
                Humidité <span x-text="ok ? d.humidite : ''"></span> % ·
                Vent <span x-text="ok ? Math.round(d.vent) : ''"></span> km/h ·
                Pluie <span x-text="ok ? d.pluie : ''"></span> mm
            </p>
        </div>
        <p class="mt-3 rounded-lg px-3 py-2 text-sm font-medium"
           :class="ok && d.conseil.niveau === 'ok' ? 'bg-green-50 text-green-800' : (ok && d.conseil.niveau === 'prudence' ? 'bg-amber-50 text-amber-800' : 'bg-red-50 text-red-800')"
           x-text="ok ? d.conseil.message : ''"></p>
        <ul class="mt-3 flex gap-4 text-xs text-gray-500">
            <template x-for="p in (ok ? d.previsions : [])" :key="p.date">
                <li><span x-text="new Date(p.date).toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric' })"></span> :
                    <span x-text="Math.round(p.min) + '° / ' + Math.round(p.max) + '°'"></span></li>
            </template>
        </ul>
    </div>
</section>
