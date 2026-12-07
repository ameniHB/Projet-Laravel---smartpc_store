# SmartPC Store

Boutique en ligne de matériel informatique (Laravel 13 / PHP 8.3, projet 2 GLID). Elle comprend :

- deux vitrines (`/` et `/catalogue` avec filtres) et une fiche produit détaillée ;
- un **assistant IA** (`/chatbot`) qui recommande des produits du catalogue ;
- l'**authentification** Laravel Fortify : inscription, connexion, mot de passe oublié, double authentification (TOTP), clés d'accès (passkeys) ;
- des **rôles et permissions** (spatie/laravel-permission) qui protègent le back-office ;
- un espace **Mon compte** (profil, mot de passe, 2FA, clés d'accès) ;
- un **panier** : en session pour les invités, en base pour les utilisateurs connectés, avec fusion à la connexion ;
- des **commandes** payées uniquement **en espèces à la livraison**, suivies par le client (« Mes commandes ») et gérées dans le back-office.

Les prix sont affichés en dinars tunisiens (DT) et l'interface est en français.

## Installation

Prérequis : PHP 8.3 (avec `pdo_mysql`, et `pdo_sqlite` pour les tests), Composer, Node.js, MySQL (Laragon).

```bash
composer install
cp .env.example .env            # puis renseigner DB_DATABASE (par défaut : mon_sitev13)
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link        # images des produits
npm install
npm run build
composer run dev                # serveur + Vite
```

Pour l'assistant IA, `OPENAI_API_KEY` est facultative : sans clé, les critères sont extraits localement.

## Comptes de démonstration

Créés par `php artisan db:seed` (`DemoUserSeeder`). Le mot de passe de tous les comptes est **`password`**.

| E-mail | Rôle | Droits |
|---|---|---|
| `admin@smartpc.test` | admin | toutes les permissions |
| `manager@smartpc.test` | manager | `category.manage`, `product.manage`, `order.view`, `order.manage` |
| `support@smartpc.test` | support | `order.view`, `review.moderate` |
| `customer@smartpc.test` | customer | aucun droit d'administration |

Chaque nouvel inscrit reçoit le rôle `customer`.

## Commandes et paiement

1. Le client remplit son panier puis clique sur « Passer la commande » (connexion requise).
2. Il saisit son adresse de livraison ; le seul mode de paiement est **espèces à la livraison**.
3. La commande est créée « En attente de confirmation », le stock est réservé et le panier vidé.
4. Le client suit ses commandes dans « Mes commandes » et peut annuler tant qu'elle est en attente.
5. Dans le back-office, le statut avance : en attente → confirmée → expédiée → livrée. « Livrée » enregistre l'encaissement des espèces. Une annulation (avant livraison) remet le stock.

La livraison est gratuite et les prix des lignes sont figés au moment de la commande.

## Back-office

| Page | Permission |
|---|---|
| `/admin/products` | `product.manage` |
| `/admin/categories` (liste, fiche avec statistiques et produits) | `category.manage` |
| `/admin/orders` (consultation) | `order.view` |
| Changement de statut d'une commande | `order.manage` |

Les autres utilisateurs reçoivent une page 403.

## Tests

Les tests (Pest) tournent sur SQLite en mémoire :

```bash
php artisan test --compact
php artisan test --compact tests/Feature/CartTest.php
php artisan test --compact --filter="merges the guest cart"
```

Si `pdo_sqlite` n'est pas activé dans le `php.ini` de Laragon, décommentez `extension=pdo_sqlite` (sinon les tests échouent avec « could not find driver »).

Formatage du code : `vendor/bin/pint --dirty`.
