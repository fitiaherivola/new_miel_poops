<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <title>Miel Poops — Gestion d'exploitations apicoles</title>
        <meta name="description" content="Suivez vos ruchers, colonies, récoltes, stocks et finances. Chaque exploitation ne voit que ses propres données.">
        @vite(['resources/css/app.css'])
    </head>
    <body class="bg-lichen font-sans text-propolis antialiased">
        @php($hero = file_exists(public_path('images/hero.jpg')) ? asset('images/hero.jpg') : null)

        <header class="bg-forest text-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
                <a href="/" class="flex items-center gap-3 font-display text-xl font-extrabold">
                    <x-application-logo class="h-9 w-9 text-miel" /> Miel Poops
                </a>
                <nav class="flex items-center gap-3 text-sm font-semibold">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-miel px-4 py-2 text-propolis hover:bg-miel-clair">Mon espace</a>
                    @else
                        <a href="{{ route('login') }}" class="px-3 py-2 hover:text-miel-clair">Se connecter</a>
                        <a href="{{ route('register') }}" class="rounded-lg bg-miel px-4 py-2 text-propolis hover:bg-miel-clair">Créer mon exploitation</a>
                    @endauth
                </nav>
            </div>
        </header>

        <section class="bg-forest text-white" @if ($hero) style="background-image:linear-gradient(rgba(20,41,29,.82),rgba(20,41,29,.82)),url('{{ $hero }}');background-size:cover;background-position:center" @endif>
            <div class="mx-auto grid max-w-6xl items-center gap-10 px-6 py-12 sm:py-20 lg:grid-cols-2">
                <div>
                    <p class="monte inline-block rounded-full bg-white/10 px-4 py-1 text-sm text-miel-clair ring-1 ring-white/20">Gestion d'exploitations apicoles</p>
                    <h1 class="monte d1 mt-4 font-display text-4xl font-extrabold tracking-tight sm:text-5xl lg:text-6xl">Pilotez votre exploitation apicole, du rucher à la vente.</h1>
                    <p class="monte d2 mt-5 max-w-xl text-lg text-miel-clair">Ruchers, colonies, campagnes, stocks, récoltes, ventes et finances au même endroit. Chaque exploitation ne voit que ses propres données.</p>
                    <div class="monte d3 mt-8 flex flex-wrap gap-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-full bg-miel px-6 py-3 font-semibold text-propolis hover:bg-miel-clair">Retourner à mon espace</a>
                        @else
                            <a href="{{ route('register') }}" class="rounded-full bg-miel px-6 py-3 font-semibold text-propolis transition hover:-translate-y-0.5 hover:bg-miel-clair">Créer mon exploitation</a>
                            <a href="{{ route('login') }}" class="rounded-full border border-white/40 px-6 py-3 font-semibold hover:bg-white/10">J'ai déjà un compte</a>
                        @endauth
                    </div>
                </div>
                <div class="monte d2">
                    <x-tournesol />
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-6 py-14">
            <h2 class="font-display text-2xl font-extrabold text-forest">Ce que vous pouvez faire</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['ruche', 'Suivre vos ruches', 'Ruchers, ruches et colonies, avec l\'historique des remplacements de reine.'],
                    ['pot', 'Gérer vos stocks', 'Entrées, sorties, seuils d\'alerte : jamais de stock négatif, même à plusieurs utilisateurs.'],
                    ['thermometre', 'Protéger votre miel', 'Après un traitement, la récolte est bloquée pendant le délai d\'attente du produit.'],
                    ['goutte', 'Vendre et analyser', 'Ventes, recettes, chiffre d\'affaires annuel, rentabilité par campagne.'],
                ] as [$icone, $titre, $texte])
                    <div class="revele rounded-3xl bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        <x-icone :nom="$icone" class="h-12 w-12" />
                        <h3 class="mt-3 font-display font-bold text-forest">{{ $titre }}</h3>
                        <p class="mt-2 text-sm text-gray-600">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-6 pb-16">
            <h2 class="font-display text-2xl font-extrabold text-forest">Un espace adapté à chaque rôle</h2>
            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['fleur', 'Responsable', 'Finances, ventes, rapports, équipe et alertes de son exploitation.'],
                    ['abeille', 'Agent', 'Saisie des interventions et récoltes sur le terrain, vue sur ses propres activités.'],
                    ['rayon', 'Administrateur', 'Gestion de la plateforme : exploitations et comptes, sans accès aux données métier.'],
                ] as [$icone, $titre, $texte])
                    <div class="revele rounded-3xl border border-forest/10 p-5">
                        <x-icone :nom="$icone" class="h-10 w-10" />
                        <h3 class="mt-2 font-display font-bold text-forest">{{ $titre }}</h3>
                        <p class="mt-2 text-sm text-gray-600">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <footer class="bg-forest py-6 text-center text-sm text-miel-pale">
            Miel Poops · Projet L3 SIO, ESMIA · Madagascar
        </footer>
        <script>
            // Apparition progressive des blocs au défilement (sans bibliothèque).
            const blocs = document.querySelectorAll('.revele');
            if ('IntersectionObserver' in window) {
                const obs = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } }), { threshold: 0.15 });
                blocs.forEach((b) => obs.observe(b));
            } else { blocs.forEach((b) => b.classList.add('visible')); }
        </script>
    </body>
</html>
