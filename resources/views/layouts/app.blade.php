<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-lichen">
            @include('layouts.navigation')

            <div class="pb-24 lg:pb-8 lg:pl-60">
                @php($groupeActif = collect(\App\Support\Navigation::groupes(Auth::user()))->firstWhere('actif', true))

                <!-- Page Heading -->
                @isset($header)
                    <header class="px-4 pt-5 sm:px-6 lg:px-8">
                        <div class="max-w-7xl mx-auto">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                {{-- Onglets : pages regroupées dans la même entrée du menu --}}
                @if ($groupeActif && count($groupeActif['enfants']) > 1)
                    <div class="px-4 pt-4 sm:px-6 lg:px-8">
                        <div class="mx-auto flex max-w-7xl gap-2 overflow-x-auto" role="tablist">
                            @foreach ($groupeActif['enfants'] as $e)
                                <a href="{{ route($e['route']) }}" @class([
                                    'whitespace-nowrap rounded-full px-4 py-1.5 text-sm font-semibold',
                                    'bg-forest text-white' => request()->routeIs($e['motif']),
                                    'bg-white text-forest hover:bg-miel-pale' => ! request()->routeIs($e['motif']),
                                ])>{{ $e['label'] }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Page Content -->
                <main>
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
