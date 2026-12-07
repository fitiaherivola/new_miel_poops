@props(['libelle', 'valeur', 'lien' => null])
<{{ $lien ? 'a' : 'div' }} @if ($lien) href="{{ $lien }}" @endif class="group flex items-center justify-between gap-3 rounded-3xl bg-forest p-5 text-white shadow-md transition hover:-translate-y-0.5 hover:shadow-lg">
    <div>
        <p class="text-sm text-miel-pale">{{ $libelle }}</p>
        <p class="font-display text-3xl font-extrabold text-miel-clair">{{ $valeur }}</p>
    </div>
    @if ($lien)
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white/10 ring-1 ring-white/20 transition group-hover:bg-miel group-hover:text-propolis" aria-hidden="true">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
        </span>
    @endif
</{{ $lien ? 'a' : 'div' }}>
