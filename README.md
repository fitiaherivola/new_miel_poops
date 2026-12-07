# Miel Poops

Plateforme SaaS de gestion d'exploitations apicoles, développée avec Laravel.

Projet individuel – ESMIA, Licence 3 SIO, module Framework PHP – Laravel (2026).

## Objectif
Centraliser le suivi des ruchers, ruches, colonies, campagnes, activités, stocks,
récoltes, ventes et finances, avec isolation stricte des données entre exploitations.

## Stack
PHP / Laravel · MySQL · Blade · API REST (Sanctum)

## Installation

```bash
composer install
npm install
npm run build
cp .env.example .env && php artisan key:generate   # puis configurer la base de données dans .env
php artisan migrate --seed          # tables + données de démonstration (comptes ci-dessous)
php artisan serve
php artisan queue:work              # worker de la file d'attente (jobs), dans un second terminal
```

Reconstruction propre de la base pour une démonstration : `php artisan migrate:fresh --seed`.
Tests : `php artisan test`.

## Interface

- Menu **à gauche** sur ordinateur, **barre du bas** sur téléphone, **5 entrées au plus** : Accueil, Élevage (ruchers, ruches, santé), Production (campagnes, activités, récoltes), Commerce (produits, mouvements, ventes, clients), Pilotage (rapports, équipe). Les pages d'un même groupe sont reliées par des onglets. Le menu s'adapte au rôle (`app/Support/Navigation.php`).
- Page d'accueil animée (abeille qui sort de la ruche et rejoint le tournesol) : SVG + CSS, sans image, figée si l'utilisateur réduit les animations.

## Contrôles de ruche et météo

- Une activité (ex. « Inspection de ruche ») peut enregistrer la **température dans la ruche**, la **température extérieure** et l'**humidité**. Valeurs hors bornes refusées (ruche 0–50 °C, humidité 0–100 %).
- La fiche d'une ruche affiche l'historique des contrôles et la **courbe de température** ; la zone du couvain doit rester entre 32 et 36,5 °C, sinon la mesure est signalée en rouge.
- **Météo du rucher** (fiche du rucher, fiche de la ruche, tableaux de bord) : API gratuite **Open-Meteo**, sans clé ni inscription. Température, humidité, vent, pluie, prévisions sur 3 jours et **conseil d'inspection** (pluie, moins de 10 °C, vent fort, forte chaleur). Chargée après l'affichage de la page, mise en cache 30 min, et l'application fonctionne normalement si le service est indisponible.
- Les coordonnées d'un rucher sont déduites de sa localisation à la création (géocodage Open-Meteo) si elles ne sont pas saisies.

## Sécurité (cahier des charges §26)

| Point | Mesure | Où |
|-------|--------|----|
| Validation | Form Requests pour chaque formulaire et l'API, règles métier dans les services | `app/Http/Requests`, `app/Services` |
| CSRF | jeton `@csrf` sur tous les formulaires (middleware web), API par jetons Bearer | Blade, `routes/api.php` |
| XSS | sortie échappée `{{ }}` partout, aucun `{!! !!}` ; testé | `SecuriteTest` |
| Mass assignment | `$fillable` explicite ; `role`, `exploitation_id`, `user_id` jamais assignables en masse ; modèles financiers et de stock : rien d'assignable | `app/Models` |
| Authentification | Breeze, mots de passe hachés (bcrypt), 8 caractères + lettres + chiffres (+ liste de mots de passe compromis en production), limitation des tentatives (5/min), compte suspendu = déconnecté | `AppServiceProvider`, `LoginRequest`, `EnsureUserIsActive` |
| Autorisations | middleware `role:`, Policies sur chaque ressource, isolation par exploitation (Global Scope) | `CheckRole`, `app/Policies` |
| API | jetons Sanctum, `throttle` (5/min connexion, 60/min ensuite) | `routes/api.php` |
| En-têtes HTTP | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS en HTTPS | `SecurityHeaders` |
| Traçabilité | accès interdits, échecs de connexion et verrouillages dans `storage/logs/metier-*.log` | canal `metier` |
| Uploads | aucun envoi de fichier dans l'application (donc aucun risque associé) | — |

En production : `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HTTPS, le seeder de démonstration refuse de s'exécuter en production (les comptes de test ont un mot de passe connu).

## Performance (téléphones modestes)

- Aucune police ni bibliothèque externe : polices système, pas d'axios, Chart.js chargé **uniquement** sur les pages avec graphique (JS de 114 Ko → 21 Ko gzip sur les autres pages), graphiques sans animation.
- Tableau de bord et rapport annuel mis en cache ; vérification des échéances limitée à une fois toutes les 15 minutes.
- Listes paginées (15 lignes), requêtes limitées aux colonnes utiles.
- En production : `npm run build`, puis `php artisan optimize` (met en cache config, routes et vues).

## Suivi sanitaire (module spécialisé) et contrainte métier

Un produit sanitaire peut avoir un **délai d'attente avant récolte** (en jours). Quand une « Intervention sanitaire » consomme ce produit sur un rucher, un traitement est enregistré (page « Santé ») et **toute récolte sur ce rucher est refusée jusqu'à la fin du délai**. Règle appliquée côté serveur dans `SanteService` (appelé par `ActiviteService` et `RecolteService`, dans la transaction).

## Architecture et mécanismes (correspondance avec le cahier des charges)

| Exigence | Où |
|----------|----|
| Services | `app/Services/*` (Stock, Activite, Campagne, Recolte, Vente, Finance, Sante, Rapport, Alerte) |
| Transactions | `ActiviteService::enregistrer` (activité + dépense + consommation + traitement), `VenteService`, `RecolteService` |
| Pas de stock négatif | contrôle dans `StockService` + contrainte SQL `CHECK (quantite_disponible >= 0)` |
| Concurrence | `lockForUpdate()` sur le produit dans `StockService` (deux sorties simultanées ne peuvent pas dépasser le stock) |
| Isolation SaaS | Global Scope `ExploitationScope` via le trait `BelongsToExploitation`, contrôlé par `IsolationExploitationTest` |
| Auth / autorisations | Breeze, middleware `role:` et `actif`, Policies (`app/Policies`) |
| Events / Listeners | `StockCritical`, `CampaignCompleted` → `AlerterStockCritique`, `AlerterCampagneTerminee` |
| Notifications | `Notifications/Alerte` (canal base de données, cloche de l'interface) |
| Jobs / Queue | `Jobs/GenererAlertesExploitation` (file `database`, lancé chaque jour par `alertes:generer`) |
| Cache | `Support/CacheExploitation` : tableau de bord et rapport annuel, clés versionnées par exploitation, invalidées à chaque écriture |
| API REST | `routes/api.php`, Sanctum, `Http/Resources/*`, validation par Form Requests, codes HTTP 201/401/403/404/422 |
| Journalisation | canal `metier` (`storage/logs/metier-*.log`) : accès interdits, récolte refusée, vente annulée, jobs |
| Sécurité | Form Requests, `$fillable`, CSRF, échappement Blade, throttle sur l'API |
| Diagramme de données | `docs/MCD.md` |
| Module personnel | rapport annuel (CA, évolution, rendements, autonomie), annulation de vente, suivi sanitaire |

## Comptes de test

Créés par `php artisan db:seed`, **uniquement pour le développement local** (rien n'est créé en production).
**Mot de passe de tous les comptes : `password`**

| Rôle | E-mail | Exploitation | Ce qu'il voit |
|------|--------|--------------|---------------|
| Administrateur | `admin@mielpoops.test` | aucune | Tableau de bord plateforme, gestion des exploitations et des utilisateurs, aucune donnée métier |
| Responsable | `responsable@mielpoops.test` | Miel Poops Test (A) | Pilotage : finances, récoltes, ventes, clients, stocks, campagnes, santé, rapports, équipe |
| Agent | `agent@mielpoops.test` | Miel Poops Test (A) | Ses activités, saisie d'activités et de récoltes, consultation |
| Responsable | `responsable2@mielpoops.test` | Apiculture Fanilo (B) | Idem, mais sur une autre exploitation : ne voit **rien** de la A |
| Agent | `agent2@mielpoops.test` | Apiculture Fanilo (B) | Idem agent, exploitation B |

Les comptes créés depuis l'écran d'inscription (nouvelle exploitation + responsable) ont le mot de passe choisi à l'inscription.
Démonstration de l'isolation : se connecter avec `responsable@…` puis `responsable2@…` et comparer les ruchers.

## Alertes

Chaque jour, `alertes:generer` envoie un job par exploitation à la file d'attente (un worker `php artisan queue:work` doit tourner). Les responsables reçoivent une alerte (cloche en haut à droite) quand un stock passe sous son seuil, qu'une campagne se termine ou qu'elle arrive à échéance. Les échéances sont vérifiées à chaque affichage : les commandes ci-dessous sont facultatives.

```bash
php artisan alertes:generer   # envoie les jobs d'alertes à la file (le worker les exécute)
php artisan schedule:work     # exécute la tâche chaque jour à 06:00 (en local)
```

En production, ajouter au cron : `* * * * * php artisan schedule:run`.

## Rapport annuel (responsable)

Menu « Rapports » : chiffre d'affaires et évolution sur la même période, projection, résultat et taux de marge, meilleurs produits et clients, rentabilité par campagne, rendement par rucher, autonomie des stocks, export CSV. Les définitions des calculs sont en tête de `app/Services/RapportService.php`.

## API REST

Authentification par jeton (Sanctum). Envoyer `Accept: application/json`.

| Méthode | URL | Rôle |
|---------|-----|------|
| POST | `/api/login` (`email`, `password`) | tous |
| GET | `/api/me` | connecté |
| POST | `/api/logout` | connecté |
| GET | `/api/ruchers`, `/api/ruches`, `/api/ruches/{id}`, `/api/campagnes`, `/api/produits`, `/api/activites` | responsable, agent |
| POST | `/api/activites` | responsable, agent |

Exemple (PowerShell) :

```powershell
$r = Invoke-RestMethod -Method Post http://127.0.0.1:8000/api/login -Body @{email='agent@mielpoops.test'; password='password'}
Invoke-RestMethod http://127.0.0.1:8000/api/ruches -Headers @{Authorization="Bearer $($r.token)"; Accept='application/json'}
```

## Plan de développement
1. Analyse, règles de gestion, MCD
2. Installation Laravel, authentification, rôles
3. Modèles, migrations, isolation multi-exploitation
4. Ruchers, ruches, colonies, campagnes, activités
5. Intrants et stocks
6. Récoltes, clients, ventes, finances
7. Module santé et délai avant récolte (fait)
8. Events, notifications, jobs, cache
9. API REST
10. Tableau de bord par rôle, rapport annuel
11. Seeders, tests, revue de sécurité
12. Documentation et rapport

## Convention de commits
`feat:` `fix:` `test:` `docs:` `refactor:` – un commit par évolution cohérente.
