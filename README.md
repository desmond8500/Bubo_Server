# Bubo Server

API Laravel 13 pour l'application [Bubo_Spents](https://github.com/desmond8500/Bubo_Spents) : authentification
par token (Sanctum) et synchronisation des dépenses, revenus, emprunts, articles, marques et fournisseurs.

## Installation

```bash
composer install
cp .env.example .env && php artisan key:generate   # régler APP_URL (adresse publique du serveur)

php artisan install:api   # installe Sanctum et charge routes/api.php (garder le routes/api.php existant)
php artisan migrate
php artisan storage:link  # sert les logos et images envoyés par l'app
php artisan serve --host=0.0.0.0
```

Pour que l'app web (Vite, port 5173) puisse appeler l'API :

```bash
php artisan config:publish cors   # puis autoriser l'origine http://localhost:5173
```

## Endpoints

| Méthode | URL                                                                                                                               | Rôle                                                                                                            |
| ------- | --------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------- |
| POST    | `/api/register`                                                                                                                   | Crée un compte (`name`, `email`, `password`), renvoie `token` et `user`                                         |
| POST    | `/api/login`                                                                                                                      | Connexion (`email`, `password`), renvoie `token` et `user`                                                      |
| POST    | `/api/logout`                                                                                                                     | Révoque le token courant (authentifié)                                                                          |
| GET     | `/api/me`                                                                                                                         | Utilisateur courant (authentifié)                                                                               |
| GET     | `/api/{budgets,categories,marques,fournisseurs,articles,depenses}`                                                                | Données communes : visibles par tous les utilisateurs connectés (avec leur `auteur`)                            |
| GET     | `/api/export/{marques,fournisseurs,articles}?format=csv\|json`                                                                    | Téléchargement du catalogue (CSV en `;` avec BOM UTF-8, ou JSON)                                                |
| GET     | `/api/{depenses_personnelles,revenus,emprunts,evenements,depenses_evenements,participations_evenements,taches_evenements,achats}` | Données privées : uniquement celles de l'utilisateur connecté                                                   |
| GET     | `/api/users`                                                                                                                      | Liste des utilisateurs et de leurs rôles (admin)                                                                |
| PATCH   | `/api/users/{id}`                                                                                                                 | Change le rôle (`admin`, `membre`, `lecteur`) (admin)                                                           |
| GET     | `/api/journal`                                                                                                                    | Journal d'activité paginé, filtres `action` et `user_id` (admin)                                                |
| POST    | `/api/sync` (authentifié)                                                                                                         | Upsert par `uuid` des lignes locales (`"deleted": true` = suppression douce), renvoie l'état complet du serveur |

Exemple de corps pour `POST /api/sync` :

```json
{
    "marques": [
        {
            "uuid": "…",
            "nom": "Nike",
            "description": null,
            "logo": "data:image/jpeg;base64,…"
        }
    ],
    "articles": [
        {
            "uuid": "…",
            "nom": "Chaussures",
            "prix": 25000,
            "images": [],
            "marque_uuid": "…",
            "fournisseur_uuid": null
        }
    ],
    "depenses": [
        {
            "uuid": "…",
            "article_uuid": "…",
            "quantite": 1,
            "montant": 25000,
            "date": "2026-11-12"
        }
    ],
    "revenus": [
        {
            "uuid": "…",
            "description": "Salaire",
            "montant": 300000,
            "date": "2026-11-01"
        }
    ],
    "emprunts": [
        {
            "uuid": "…",
            "description": "Prêt Moussa",
            "montant": 50000,
            "date": "2026-11-05",
            "deleted": true
        }
    ]
}
```

## Authentification

L'API utilise des tokens Laravel Sanctum (en-tête `Authorization: Bearer <token>`). Chaque ligne appartient à
un utilisateur (`user_id`) : un utilisateur ne voit et ne modifie que ses propres données.

Après `php artisan install:api` (qui installe Sanctum), ajouter le trait au modèle `User` généré par le squelette :

```php
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    // ...
}
```

Les lignes créées avant l'ajout de `user_id` n'ont pas de propriétaire et ne sont renvoyées à personne.
L'inscription est ouverte : pour la fermer en production, retirer la route `POST /api/register`.

## Données communes, données privées et rôles

| Données                                                                              | Visibilité                                            |
| ------------------------------------------------------------------------------------ | ----------------------------------------------------- |
| **Catégories**, marques, fournisseurs, articles, **dépenses générales** (`depenses`) | communes : tous les utilisateurs connectés les voient |
| **Dépenses personnelles**, revenus, emprunts                                         | privées : uniquement leur propriétaire                |

Chaque ligne commune garde son auteur (`user_id` et `auteur.name`). Droits d'écriture sur les données communes :

| Rôle                  | Données communes                                                                 | Données privées |
| --------------------- | -------------------------------------------------------------------------------- | --------------- |
| `admin`               | lit, crée, corrige et supprime celles de tous ; gère les rôles et lit le journal | les siennes     |
| `membre` (par défaut) | lit tout, crée, corrige et supprime les siennes                                  | les siennes     |
| `lecteur`             | lit seulement                                                                    | les siennes     |

Le premier compte créé est administrateur ; à la migration, le compte existant le plus ancien le devient.
Il reste toujours au moins un administrateur. Les écritures refusées par `/api/sync` sont comptées dans `refuses`
(exemple : `{"articles": 1}`) ; la réponse contient aussi `moi` (utilisateur courant avec son rôle à jour).

## Journal d'activité

La table `journal` enregistre : inscriptions, connexions (réussies et échouées), déconnexions, changements de rôle,
et créations / modifications / suppressions de données. Le contenu des données privées n'est jamais journalisé
(seulement le type d'action et l'identifiant). Consultation : `GET /api/journal` (admin).

## Mode de paiement, prêts et budget

- **Mode de paiement** (`mode_paiement`, facultatif) sur les dépenses, dépenses personnelles, revenus et emprunts :
  `orange_money`, `wave`, `espece`, `virement`, `cheque`. Toute autre valeur est refusée (422).
- **Emprunts** : `rembourse` (booléen) et `date_remboursement`. Marquer un prêt remboursé sans date utilise la date du jour ;
  l'annuler efface la date.
- **Budget** (`budgets`, commun) : une suite de crédits (`description`, `montant` > 0, `date`). Le premier est le solde de départ,
  les suivants alimentent le budget au fil du temps. Le solde de chaque mois (report des mois précédents + crédits − dépenses
  générales) est calculé par l'application à partir de ces crédits et des dépenses générales, qui sont visibles par tous.
  Les droits sont ceux des autres données communes (lecteur : lecture seule).

## Mot de passe oublié

- `POST /api/forgot-password` `{email}` : envoie un code à 6 chiffres par e-mail (valable 15 min, 3 demandes par minute au plus).
  La réponse est la même que le compte existe ou non. Si l'envoi échoue : 503 avec un message invitant à passer par un administrateur.
- `POST /api/reset-password` `{email, code, password, password_confirmation}` : change le mot de passe, ferme toutes les sessions
  du compte et renvoie un nouveau token (comme `/login`). Le code est annulé après 5 erreurs.
- `POST /api/password` (connecté) `{current_password, password, password_confirmation}` : changer son mot de passe ;
  les autres sessions sont fermées.
- `POST /api/users/{id}/password` (administrateur) : génère un mot de passe temporaire de 10 caractères, renvoyé une seule fois,
  et déconnecte la personne. Secours quand l'e-mail n'arrive pas.

**Envoi des e-mails** : par défaut `MAIL_MAILER=log` (les e-mails vont dans `storage/logs/laravel.log`, rien n'est envoyé).
Pour de vrais envois, renseigner dans `.env` un serveur SMTP, par exemple :

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.votre-hebergeur.com
MAIL_PORT=587
MAIL_USERNAME=bubo@votre-domaine.com
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=bubo@votre-domaine.com
MAIL_FROM_NAME="Bubo Spents"
```

puis `php artisan config:clear`.

## Achats à faire

- **Achats** (`achats`, commun au foyer) : `article_uuid` ou `designation` (l'un des deux obligatoire), `quantite`,
  `montant_estime`, `fournisseur_uuid`, `urgent`, `fait`, `fait_le`, `note`.
- Donnée **collaborative** (`SyncController::COLLABORATIVE`) : tout membre peut cocher, modifier ou retirer n'importe quelle
  ligne, pas seulement les siennes ; un lecteur la consulte sans la modifier. L'auteur reste celui qui a ajouté l'achat.
- `php artisan migrate` crée la table.

## Événements

- **Événements** (`evenements`, privés) : `nom`, `type` (`mariage`, `bapteme`, `anniversaire`, `fete`, `voyage`, `ceremonie`, `autre`),
  `date`, `date_fin`, `lieu`, `budget` (enveloppe prévue, facultative), `description`.
- **Dépenses d'événement** (`depenses_evenements`, privées) : `evenement_uuid`, `designation`, `categorie_uuid`, `montant_prevu`
  (estimation), `effectuee` (booléen) ; une dépense effectuée exige `montant` et `date` (et accepte `mode_paiement`), sinon 422.
- **Participations** (`participations_evenements`, privées) : dons reçus pour un événement : `evenement_uuid`, `personne_uuid`
  (facultatif), `nature` (`argent` ou `nature`), `montant` (somme reçue ou valeur estimée), `description`, `mode_paiement`, `date`, `note`.
- **Listes d'un événement** (`taches_evenements`, privées) : `evenement_uuid`, `liste` (`a_faire` : tâches à faire,
  `a_ameliorer` : points à améliorer), `titre`, `faite` (booléen, coché), `echeance` (date facultative), `note`.
- Prévu, payé, reste à payer, marge sur le budget, dons reçus et reste à charge sont calculés par l'application.
  `php artisan migrate` crée les tables.

## Téléchargement du catalogue

```bash
curl -H "Authorization: Bearer <token>" "https://buboserver.yonkou.info/api/export/articles?format=csv" -o articles.csv
```

Colonnes CSV : `nom;description;logo` (marques, fournisseurs) et `nom;prix;description;marque;fournisseur;images`
(articles : `nom;reference;prix;unite;poids;description;marque;fournisseur;categorie;caracteristiques;images`, images séparées par `|`). Les cellules commençant par `=`, `+`, `-` ou `@` sont préfixées d'une apostrophe
pour empêcher l'exécution de formules à l'ouverture dans un tableur. Chaque export est journalisé.

## Articles : détails

Un article peut porter `categorie_uuid`, `reference`, `unite` (piece, kg, g, l, ml, m, paquet, carton, sac, boite), `poids` (en kg ou selon l'unité) et `caracteristiques` (texte libre). Migration : `php artisan migrate --force`.
