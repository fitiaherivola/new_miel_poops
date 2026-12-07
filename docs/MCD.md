# Diagramme de données (MCD / entité-relation)

Toutes les tables métier portent `exploitation_id` : c'est la clé de l'isolation SaaS
(Global Scope `ExploitationScope`, trait `BelongsToExploitation`).

```mermaid
erDiagram
    EXPLOITATIONS ||--o{ USERS : emploie
    EXPLOITATIONS ||--o{ RUCHERS : possede
    EXPLOITATIONS ||--o{ PRODUITS : stocke
    EXPLOITATIONS ||--o{ CLIENTS : sert
    RUCHERS ||--o{ RUCHES : contient
    RUCHES ||--o{ COLONIES : abrite
    RUCHERS ||--o{ CAMPAGNES : "unite de production"
    CAMPAGNES ||--o{ ACTIVITES : "regroupe"
    RUCHERS ||--o{ ACTIVITES : concerne
    RUCHES ||--o{ ACTIVITES : concerne
    USERS ||--o{ ACTIVITES : realise
    ACTIVITES ||--o{ MOUVEMENTS_STOCK : consomme
    PRODUITS ||--o{ MOUVEMENTS_STOCK : "entree / sortie"
    ACTIVITES ||--o{ TRAITEMENTS : "intervention sanitaire"
    PRODUITS ||--o{ TRAITEMENTS : "delai d'attente"
    RUCHERS ||--o{ TRAITEMENTS : "recolte interdite"
    CAMPAGNES ||--o{ RECOLTES : produit
    PRODUITS ||--o{ RECOLTES : "produit fini"
    CLIENTS ||--o{ VENTES : achete
    VENTES ||--o{ LIGNES_VENTE : detaille
    PRODUITS ||--o{ LIGNES_VENTE : vendu
    VENTES ||--o| OPERATIONS_FINANCIERES : "recette"
    ACTIVITES ||--o| OPERATIONS_FINANCIERES : "depense"
    CAMPAGNES ||--o{ OPERATIONS_FINANCIERES : rattache
    USERS ||--o{ NOTIFICATIONS : recoit

    EXPLOITATIONS { int id string nom string localisation string type int capacite_ruches string statut }
    USERS { int id string email string role bool actif int exploitation_id }
    RUCHERS { int id string code string nom int capacite_max string etat }
    RUCHES { int id string code string type string statut int rucher_id }
    COLONIES { int id string identifiant string etat string statut int ruche_id }
    CAMPAGNES { int id string code string statut date date_debut date date_fin_prevue int rucher_id }
    ACTIVITES { int id string type date date_activite decimal cout int campagne_id int user_id }
    PRODUITS { int id string code string categorie decimal quantite_disponible decimal seuil_minimum int delai_attente_jours }
    MOUVEMENTS_STOCK { int id string type string origine decimal quantite int produit_id }
    TRAITEMENTS { int id int rucher_id int produit_id date date_traitement date fin_delai }
    RECOLTES { int id date date_recolte decimal quantite int campagne_id int produit_id }
    CLIENTS { int id string nom }
    VENTES { int id date date_vente decimal total timestamp annulee_at int client_id }
    LIGNES_VENTE { int id decimal quantite decimal prix_unitaire int vente_id int produit_id }
    OPERATIONS_FINANCIERES { int id string type string categorie decimal montant date date_operation }
```
