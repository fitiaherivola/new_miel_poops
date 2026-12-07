@php($groupes = \App\Support\Navigation::groupes(Auth::user()))

{{-- Barre latérale (ordinateur) --}}
<aside class="fixed inset-y-0 left-0 z-40 hidden w-60 flex-col bg-forest text-white lg:flex">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-6 py-6 font-display text-xl font-extrabold">
        <x-icone nom="abeille" class="h-9 w-9" /> Miel Poops
    </a>

    <nav class="flex-1 space-y-1 px-3" aria-label="Navigation principale">
        @foreach ($groupes as $g)
            <a href="{{ route($g['route']) }}" @class([
                'flex items-center gap-3 rounded-2xl px-4 py-3 text-sm font-semibold transition',
                'bg-miel text-propolis' => $g['actif'],
                'text-miel-pale hover:bg-forest-2' => ! $g['actif'],
            ]) @if ($g['actif']) aria-current="page" @endif>
                <x-picto :nom="$g['icone']" /> {{ $g['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-4 text-xs text-miel-pale">
        <p class="font-semibold text-white">{{ Auth::user()->name }}</p>
        <p>{{ Auth::user()->role->label() }}</p>
    </div>
</aside>

{{-- Barre du haut : compte et alertes --}}
<div class="sticky top-0 z-30 flex h-14 items-center justify-between bg-forest px-4 text-white lg:justify-end lg:bg-transparent lg:px-8 lg:pt-3">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-display font-extrabold lg:hidden">
        <x-icone nom="abeille" class="h-8 w-8" /> Miel Poops
    </a>

    <div class="flex items-center gap-2 lg:rounded-full lg:bg-forest lg:px-3 lg:py-1 lg:shadow-lg">
        <x-cloche />
        <x-dropdown align="right" width="48">
            <x-slot name="trigger">
                <button class="inline-flex items-center gap-2 rounded-full px-2 py-1 text-sm font-medium text-gray-100 hover:bg-forest-2 focus:outline-none focus:ring-2 focus:ring-miel">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-miel text-sm font-bold text-propolis">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                    <span class="hidden max-w-[10rem] truncate sm:inline">{{ Auth::user()->name }}</span>
                </button>
            </x-slot>

            <x-slot name="content">
                <div class="border-b px-4 py-2 text-xs text-gray-500">{{ Auth::user()->email }}</div>
                <x-dropdown-link :href="route('profile.edit')">Profil</x-dropdown-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Se déconnecter</x-dropdown-link>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</div>

{{-- Barre du bas (téléphone) : 5 entrées au plus --}}
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-white/10 bg-forest pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Navigation principale">
    <ul class="mx-auto flex max-w-lg justify-around px-2 py-1.5">
        @foreach ($groupes as $g)
            <li class="flex-1">
                <a href="{{ route($g['route']) }}" @class([
                    'mx-0.5 flex flex-col items-center gap-0.5 rounded-2xl px-1 py-1.5 text-[11px] font-semibold',
                    'bg-miel text-propolis' => $g['actif'],
                    'text-miel-pale' => ! $g['actif'],
                ]) @if ($g['actif']) aria-current="page" @endif>
                    <x-picto :nom="$g['icone']" class="h-6 w-6" />
                    <span class="max-w-full truncate">{{ $g['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
