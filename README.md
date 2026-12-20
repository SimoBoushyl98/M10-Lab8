# LAB 8 – API REST CRUD avec PHP et Laravel

API REST de gestion de produits réalisée avec Laravel 13 et MySQL : opérations CRUD,
validation par Form Requests, réponses JSON via API Resources, pagination, filtrage
par nom et par prix, tri multi-colonnes et relation One-to-Many entre catégories et produits.

- Framework : Laravel 13 (PHP 8.3 minimum)
- Base de données : MySQL 8 (ou MariaDB)
- Tests : PHPUnit (36 tests), collection Postman (22 requêtes)

## Sommaire

- [Prérequis](#prérequis)
- [Installation](#installation)
- [Endpoints](#endpoints)
- [Filtrage, tri et pagination](#filtrage-tri-et-pagination)
- [Validation](#validation)
- [Format des réponses](#format-des-réponses)
- [Relation Category / Product](#relation-category--product)
- [Tests automatisés](#tests-automatisés)
- [Collection Postman](#collection-postman)
- [Captures d'écran](#captures-décran)
- [Structure du projet](#structure-du-projet)
- [Écarts par rapport au code de l'énoncé](#écarts-par-rapport-au-code-de-lénoncé)
- [Laravel, Spring Boot et Express.js](#laravel-spring-boot-et-expressjs)

## Prérequis

- PHP 8.3 ou plus, avec les extensions `openssl`, `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `curl`, `intl`
- Composer 2
- MySQL 8 ou MariaDB (XAMPP, WAMP, Laragon ou Docker)
- Postman, pour la collection de tests (facultatif)

Vérification rapide :

```bash
php -v
composer --version
php -m
```

## Installation

**1. Récupérer le projet et ses dépendances**

```bash
git clone <url-du-depot> lab8-api
cd lab8-api
composer install
```

**2. Configurer l'environnement**

```bash
cp .env.example .env        # Windows : copy .env.example .env
php artisan key:generate
```

Le fichier `.env.example` est déjà configuré pour MySQL. Adapter les identifiants si besoin :

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lab8
DB_USERNAME=root
DB_PASSWORD=
```

**3. Créer la base de données**

```sql
CREATE DATABASE IF NOT EXISTS lab8
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

**4. Créer les tables et insérer les données de démonstration**

```bash
php artisan migrate --seed
```

Les seeders ajoutent 4 catégories et 24 produits, soit 3 pages de résultats. Ils peuvent être
relancés (`php artisan db:seed`) sans créer de doublons. Pour repartir d'une base vide :
`php artisan migrate:fresh --seed` (supprime toutes les tables).

**5. Démarrer le serveur**

```bash
php artisan serve
```

L'API répond sur `http://127.0.0.1:8000/api`. Vérification :

```bash
curl http://127.0.0.1:8000/api/products -H "Accept: application/json"
php artisan route:list --path=api
```

## Endpoints

| Méthode | URL | Action | Succès |
|---|---|---|---|
| GET | `/api/products` | Liste paginée, filtrable et triable | 200 |
| POST | `/api/products` | Création d'un produit | 201 |
| GET | `/api/products/{id}` | Détail d'un produit | 200 |
| PUT / PATCH | `/api/products/{id}` | Modification complète ou partielle | 200 |
| DELETE | `/api/products/{id}` | Suppression | 204 |

Les cinq routes sont générées par `Route::apiResource('products', ProductController::class)`
dans `routes/api.php`. Le préfixe `/api` est ajouté par `bootstrap/app.php`.

Codes d'erreur :

| Code | Cas |
|---|---|
| 404 | Produit ou route inexistant : `{"message": "Ressource introuvable."}` |
| 422 | Données ou paramètres invalides, avec le détail dans `errors` |

## Filtrage, tri et pagination

Paramètres acceptés par `GET /api/products` (tous facultatifs et combinables) :

| Paramètre | Rôle | Exemple |
|---|---|---|
| `name` | Recherche partielle sur le nom, sans tenir compte de la casse | `?name=Lenovo` |
| `price_min` | Prix minimum, inclus | `?price_min=5000` |
| `price_max` | Prix maximum, inclus. Doit être ≥ `price_min` si les deux sont fournis | `?price_max=12000` |
| `sort` | Une ou plusieurs colonnes séparées par des virgules : `id`, `name`, `price`, `quantity`, `created_at` | `?sort=price,quantity` |
| `direction` | `asc` (par défaut) ou `desc`, appliqué à toutes les colonnes de tri | `?direction=desc` |
| `page` | Numéro de page (10 produits par page) | `?page=2` |

Exemples :

```text
GET /api/products?page=2
GET /api/products?name=Lenovo&price_min=5000&price_max=12000
GET /api/products?sort=price&direction=desc
GET /api/products?sort=price,quantity&direction=asc
```

Les colonnes de tri passent par une liste blanche : une colonne inconnue est ignorée, ce qui
empêche d'injecter un nom de colonne dans la requête SQL. L'`id` est toujours ajouté en dernier
critère pour que l'ordre reste stable d'une page à l'autre. Les liens de pagination conservent
les filtres et le tri (`withQueryString()`).

## Validation

Les règles sont dans `app/Http/Requests`. Une requête invalide reçoit une réponse 422 et le
contrôleur n'est pas exécuté.

| Champ | Création (`ProductStoreRequest`) | Modification (`ProductUpdateRequest`) |
|---|---|---|
| `name` | obligatoire, texte, 255 caractères max | facultatif ; s'il est envoyé : non vide, 255 max |
| `description` | facultatif | facultatif, `null` accepté |
| `price` | obligatoire, nombre ≥ 0 | facultatif ; s'il est envoyé : nombre ≥ 0 |
| `quantity` | obligatoire, entier ≥ 0 | facultatif ; s'il est envoyé : entier ≥ 0 |
| `category_id` | facultatif, doit exister dans `categories` | facultatif, `null` détache le produit de sa catégorie |

Grâce au mot-clé `sometimes`, un `PATCH` ne modifie que les champs envoyés.

Exemple d'erreur :

```json
{
    "message": "The name field is required. (and 2 more errors)",
    "errors": {
        "name": ["The name field is required."],
        "price": ["The price field must be at least 0."],
        "quantity": ["The quantity field must be at least 0."]
    }
}
```

## Format des réponses

Les produits passent par `ProductResource`, qui enveloppe les données dans `data` et n'expose
pas `updated_at`. Le prix est renvoyé sous forme de chaîne (`"8500.00"`) pour éviter les
erreurs d'arrondi des nombres à virgule.

```json
{
    "data": {
        "id": 1,
        "name": "Ordinateur portable Lenovo",
        "description": "Intel Core i7, 16 Go RAM, SSD 512 Go",
        "price": "8500.00",
        "quantity": 10,
        "category_id": 1,
        "category": { "id": 1, "name": "Informatique" },
        "created_at": "2026-12-01T18:38:59+00:00"
    }
}
```

La liste ajoute `links` (first, last, prev, next) et `meta` (current_page, last_page,
per_page, total…). La création renvoie aussi l'en-tête `Location` vers le nouveau produit.

## Relation Category / Product

- Table `categories` (id, name) et clé étrangère `products.category_id`
- `Category::products()` : `hasMany`, une catégorie contient plusieurs produits
- `Product::category()` : `belongsTo`, un produit appartient à une catégorie
- `category_id` est nullable, et la suppression d'une catégorie supprime ses produits (`cascadeOnDelete`)

La catégorie est chargée avec `with('category')` : une seule requête supplémentaire par page,
quel que soit le nombre de produits.

```bash
php artisan tinker
> App\Models\Category::first()->products;
> App\Models\Product::first()->category;
```

## Tests automatisés

```bash
php artisan test
```

36 tests (123 assertions) couvrent les cinq endpoints, les cas d'erreur 404 et 422, les filtres,
le tri, la pagination et la relation Category / Product. Ils tournent sur une base SQLite en
mémoire (voir `phpunit.xml`) : MySQL n'est pas nécessaire et les données de `lab8` ne sont pas
touchées.

| Fichier | Contenu |
|---|---|
| `tests/Feature/Api/Products/ListProductsTest.php` | pagination, filtres, tri, paramètres invalides |
| `tests/Feature/Api/Products/StoreProductTest.php` | création, 201, champs obligatoires, catégorie inexistante |
| `tests/Feature/Api/Products/ShowProductTest.php` | détail, catégorie absente, 404 |
| `tests/Feature/Api/Products/UpdateProductTest.php` | PATCH partiel, PUT complet, 422, 404 |
| `tests/Feature/Api/Products/DestroyProductTest.php` | suppression 204, 404 |
| `tests/Feature/Models/CategoryProductRelationTest.php` | hasMany, belongsTo, suppression en cascade |

## Collection Postman

Fichier : [`postman/LAB8-Laravel-Products-API.postman_collection.json`](postman/LAB8-Laravel-Products-API.postman_collection.json)
(format Postman Collection v2.1).

1. Lancer `php artisan migrate --seed` puis `php artisan serve`.
2. Dans Postman : **Import**, choisir le fichier.
3. Ouvrir la collection, puis **Run collection** en gardant l'ordre des dossiers.

| Dossier | Requêtes |
|---|---|
| 1. CRUD | création, création avec catégorie, liste, détail, PATCH, PUT, suppression, 404 |
| 2. Filtrage, tri et pagination | page 2, nom, prix min, prix max, intervalle, tri décroissant, tri multi-colonnes, combinaison |
| 3. Validation (erreurs 422) | corps vide, valeurs négatives, catégorie inexistante, intervalle de prix inversé, direction invalide |

Chaque requête contient des tests (`pm.test`) sur le code HTTP et le contenu de la réponse :
46 assertions au total. Variables de la collection :

- `baseUrl` : `http://127.0.0.1:8000/api`
- `categoryId` : `2` (Téléphonie quand le seed est lancé sur une base vide)
- `productId`, `productWithCategoryId` : remplies automatiquement à la création

Le dossier CRUD supprime les produits qu'il crée : la collection peut être relancée autant de fois que nécessaire.

## Captures d'écran

### Environnement Laravel

![php artisan about](docs/screenshots/01-artisan-about.png)

### Migrations et seeders

![php artisan migrate:fresh --seed](docs/screenshots/02-migrate-fresh-seed.png)

![php artisan migrate:status](docs/screenshots/03-migrate-status.png)

### Routes de l'API

![php artisan route:list --path=api](docs/screenshots/04-route-list.png)

### Tests PHPUnit

![php artisan test](docs/screenshots/05-tests.png)

### Liste paginée triée par prix décroissant

Seuls les deux premiers produits sont affichés (`jq '.data |= .[:2]'`) pour garder la capture lisible.

![GET /api/products](docs/screenshots/06-get-products-paginated.png)

### Création d'un produit (201)

![POST /api/products](docs/screenshots/07-post-product-201.png)

### Erreurs de validation (422)

![POST /api/products invalide](docs/screenshots/08-post-product-422.png)

### Modification, suppression et produit introuvable

![PATCH, DELETE et 404](docs/screenshots/09-patch-delete-404.png)

### Filtres, tri multi-colonnes et pagination

À prix égal (450.00), le hub (quantité 0) passe avant le clavier (quantité 80) : la deuxième colonne de tri départage.

![Filtres et tri](docs/screenshots/10-filters-and-sort.png)

### Relation Category / Product dans Tinker

![php artisan tinker](docs/screenshots/11-tinker-relation.png)

## Structure du projet

```text
app/
├── Http/
│   ├── Controllers/Api/ProductController.php  CRUD, filtres, tri, pagination
│   ├── Requests/ProductStoreRequest.php       validation de la création
│   ├── Requests/ProductUpdateRequest.php      validation de la modification
│   └── Resources/                             ProductResource, CategoryResource
└── Models/                                    Product, Category
bootstrap/app.php                              routes /api, erreurs JSON
database/
├── migrations/                                products, categories, products.category_id
├── factories/                                 ProductFactory, CategoryFactory
└── seeders/                                   CategorySeeder, ProductSeeder
routes/api.php                                 Route::apiResource('products', ...)
tests/Feature/                                 tests des endpoints et de la relation
postman/                                       collection Postman v2.1
docs/screenshots/                              captures d'écran
```

## Écarts par rapport au code de l'énoncé

Le code suit les étapes du lab, avec quelques corrections relevées pendant les tests :

- **`price_max` seul.** Avec la règle `gte:price_min` de l'énoncé, `?price_max=1000` sans
  `price_min` renvoyait une erreur 422. La comparaison n'est faite que si `price_min` est fourni.
- **Paramètres vides.** `?name=` renvoyait une erreur 422 ; les filtres vides sont maintenant ignorés (`nullable`).
- **Type de retour de `store()`.** Déclarer `ProductResource` tout en renvoyant
  `->response()->setStatusCode(201)` provoque une erreur 500 : la méthode déclare `JsonResponse`.
  Elle ajoute aussi l'en-tête `Location`.
- **`ProductStoreRequest`.** Les règles `sometimes` laissaient passer un corps vide jusqu'à MySQL
  (erreur SQL 500). `name`, `price` et `quantity` sont obligatoires à la création, et
  `category_id` est validé comme le demande l'étape 19.
- **Réponse 404.** En mode debug, Laravel renvoyait la trace de pile complète. L'API renvoie
  maintenant `{"message": "Ressource introuvable."}`.
- **Catégorie dans les réponses.** Chargée avec `with('category')` et exposée par `CategoryResource`.

## Laravel, Spring Boot et Express.js

| Critère | Laravel | Spring Boot | Express.js |
|---|---|---|---|
| Langage | PHP | Java | JavaScript / TypeScript |
| ORM | Eloquent | JPA / Hibernate | Prisma, Sequelize, TypeORM… |
| Validation | Form Requests | Bean Validation | Zod, Joi… |
| Migrations | intégrées | Flyway / Liquibase | Prisma, Knex… |
| CLI | Artisan | Maven / Gradle | npm et outils tiers |
| Courbe d'apprentissage | modérée | plus élevée | faible au départ |

Laravel fournit d'origine l'ORM, les migrations, la validation et la mise en forme JSON, ce qui
permet d'écrire une API REST complète en peu de code. Spring Boot vise plutôt les applications
d'entreprise (typage statique, transactions, Spring Security), tandis qu'Express laisse au
développeur le choix et l'assemblage de chaque bibliothèque.
