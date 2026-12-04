# Gestion des congés et absences

Application de gestion des congés et absences des salariés (projet CDA 26-01).
Elle centralise les demandes d'absence, suit leur validation et donne aux RH
une vue complète des demandes et de l'historique des décisions.

Un seul projet Symfony regroupe l'API REST (API Platform) et l'interface web.

Réalisé avec Symfony 8.1, API Platform 5 et MySQL 8.4.

## Sommaire

- [Fonctionnalités](#fonctionnalités)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Configuration](#configuration)
- [Base de données](#base-de-données)
- [Lancer l'application](#lancer-lapplication)
- [Authentification](#authentification)
- [Gestion des comptes](#gestion-des-comptes)
- [Soldes de congés](#soldes-de-congés)
- [Tests](#tests)
- [Documentation](#documentation)
- [Workflow Git](#workflow-git)

## Fonctionnalités

| Rôle | Actions possibles |
|---|---|
| Salarié | Créer, consulter, modifier et annuler ses propres demandes (tant qu'elles sont en attente) |
| Manager | Valider ou refuser les demandes de son équipe, consulter l'historique des décisions |
| RH | Superviser toutes les demandes, gérer les types d'absence |
| Administrateur | Gérer les comptes et les rôles (aucun accès aux absences) |

## Prérequis

| Outil | Version |
|---|---|
| PHP | 8.4 ou supérieur, avec les extensions `ctype`, `iconv`, `pdo_mysql`, `openssl` |
| Composer | 2.x |
| Symfony CLI | dernière version — [guide d'installation](https://symfony.com/download) |
| MySQL | 8.4, en local (par exemple avec Laragon) **ou** avec Docker + Docker Compose |
| Git | version récente |

Vérifier l'environnement :

```bash
symfony check:requirements
```

## Installation

```bash
git clone https://github.com/underfr/CDA-26-01-Back-End.git
cd CDA-26-01-Back-End
composer install
```

## Configuration

Le fichier `.env` est versionné et ne contient **que des valeurs par défaut**.
Les valeurs propres à chaque machine et les secrets vont dans un fichier `.env.local`, ignoré par Git.

Créer `.env.local` à la racine du projet :

```dotenv
APP_SECRET=remplacer_par_une_chaine_aleatoire
JWT_PASSPHRASE=remplacer_par_votre_passphrase
DATABASE_URL="mysql://root:@127.0.0.1:3306/cda_absences?serverVersion=8.4.3&charset=utf8mb4"
```

> Utilisez un **nom de base dédié à ce projet** (par exemple `cda_absences`) : le nom par défaut `app`
> est peut-être déjà utilisé par un autre projet Symfony sur votre machine.

Générer un `APP_SECRET` aléatoire :

```bash
php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"
```

### Clés JWT

L'API utilise une authentification par JWT (LexikJWTAuthenticationBundle).
Générer la paire de clés — la commande utilise le `JWT_PASSPHRASE` défini dans `.env.local` :

```bash
php bin/console lexik:jwt:generate-keypair
```

Les clés sont créées dans `config/jwt/` (`private.pem`, `public.pem`).
Elles sont **ignorées par Git** et ne doivent jamais être commitées. Chaque développeur génère ses propres clés et sa propre passphrase.

> **Windows :** si la commande échoue avec `error:80000003:system library::No such process`,
> OpenSSL ne trouve pas son fichier de configuration. Faites pointer `OPENSSL_CONF` vers le fichier
> `openssl.cnf` fourni avec PHP, puis ouvrez un nouveau terminal :
>
> ```bash
> setx OPENSSL_CONF "C:\chemin\vers\php\extras\ssl\openssl.cnf"
> ```

## Base de données

Deux possibilités pour faire tourner MySQL 8.4.

**MySQL en local (par exemple Laragon)** : démarrer MySQL, renseigner `DATABASE_URL` dans `.env.local`
(voir [Configuration](#configuration)), puis créer la base et le schéma :

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate --no-interaction
```

**Docker** : ne pas renseigner `DATABASE_URL` dans `.env.local`. Le port MySQL est choisi au hasard
par Docker ; la Symfony CLI le détecte et fournit l'URL de connexion automatiquement, à condition de
lancer les commandes avec `symfony console` :

```bash
docker compose up -d
symfony console doctrine:database:create --if-not-exists
symfony console doctrine:migrations:migrate --no-interaction
```

### Fixtures et comptes de démonstration

Charger les données de démonstration (comptes de chaque rôle, types d'absence, demandes de statuts variés) :

```bash
php bin/console doctrine:fixtures:load --no-interaction
```

> ⚠️ Cette commande **vide** la base avant de charger les fixtures.

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `adm@example.com` | `password` |
| RH | `hr1@example.com`, `hr2@example.com` | `password` |
| Manager | `m1@example.com` (équipe : E1, E2), `m2@example.com` (manager de M1 ; équipe : E3, E4, E5) | `password` |
| Salarié | `e1@example.com` à `e4@example.com` | `password` |
| Salarié désactivé | `e5@example.com` (ne peut pas se connecter) | `password` |

Ces comptes sont **uniquement des données de démonstration** et ne doivent jamais être utilisés en production.

Les fixtures créent aussi les soldes de congés **2026** de chaque compte (sauf l'administrateur). E3 n'a
plus que 2 jours de congés payés : il sert à montrer le refus pour solde insuffisant. Pour les demandes
de 2027, ouvrir l'année avec `php bin/console app:leave-balance:open-year 2027`.

## Lancer l'application

```bash
symfony serve -d
```

L'API et l'interface web sont servies par le même serveur :

| URL | Description |
|---|---|
| `https://127.0.0.1:8000/` | Interface web |
| `https://127.0.0.1:8000/api` | Point d'entrée de l'API |
| `https://127.0.0.1:8000/api/docs` | Documentation OpenAPI (Swagger UI) |

Arrêter le serveur (et la base si elle tourne avec Docker) :

```bash
symfony server:stop
docker compose down
```

## Authentification

### Obtenir un token

```http
POST /api/login
Content-Type: application/json

{
  "email": "e1@example.com",
  "password": "password"
}
```

Réponse `200 OK` :

```json
{ "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..." }
```

Seule la méthode `POST` est acceptée sur `/api/login` (toute autre méthode renvoie `405`).

### Utiliser le token

Envoyer le token dans l'en-tête `Authorization` de chaque requête :

```http
Authorization: Bearer <token>
```

Routes publiques : `/api/login`, `/api/docs` et le point d'entrée `/api`. Toutes les autres routes `/api` exigent un token valide.

> Le point d'entrée `/api` liste les ressources disponibles. Il est public car `/api/docs`, déjà public,
> décrit l'intégralité de l'API : il ne révèle aucune information supplémentaire.

### Utilisateur connecté

Après la connexion, le front récupère le profil de l'utilisateur avec son token :

```http
GET /api/me
Authorization: Bearer <token>
```

Réponse `200 OK` :

```json
{
  "id": 8,
  "email": "e1@example.com",
  "roles": ["ROLE_USER"],
  "firstName": "Emma",
  "lastName": "Moreau",
  "managerName": "Manon Leroy"
}
```

- `roles` contient toujours `ROLE_USER`, même si aucun rôle n'est enregistré en base.
- `managerName` vaut `null` quand l'utilisateur n'a pas de manager.
- Le mot de passe n'est jamais renvoyé.
- Sans token : `401`.

### Durée de vie du token

Un token est valable **1 heure** (`token_ttl: 3600` dans `config/packages/lexik_jwt_authentication.yaml`).
Il n'y a pas de *refresh token* : à l'expiration, l'utilisateur doit se reconnecter.

Cette durée limite le temps pendant lequel un token volé reste utilisable, tout en restant
confortable pour des tâches RH courtes.

Le token est **signé, pas chiffré** : son contenu (rôles, email, expiration) est lisible par tous,
mais il ne peut pas être modifié sans invalider la signature. Ne jamais y mettre de donnée sensible.

### Comptes désactivés

Un compte désactivé (`isActive = false`) ne peut pas se connecter. La vérification est faite par
`App\Security\UserChecker` sur les deux firewalls :

- à la connexion, **après** la vérification du mot de passe : un mauvais mot de passe ne révèle jamais qu'un compte est désactivé ;
- à chaque requête sur l'API : un utilisateur désactivé alors qu'il détient un token encore valide est refusé immédiatement.

### Rôles

| Rôle | Signification | Hérite de |
|---|---|---|
| `ROLE_USER` | Salarié — attribué à **tous** les utilisateurs par `User::getRoles()` | — |
| `ROLE_MANAGER` | Manager d'une équipe | `ROLE_USER` |
| `ROLE_HR` | Responsable RH | `ROLE_USER` |
| `ROLE_ADMIN` | Administrateur des comptes | — |

> ⚠️ Comme tous les utilisateurs ont `ROLE_USER`, l'administrateur l'a aussi. Les endpoints liés aux
> absences doivent exclure explicitement l'administrateur : `is_granted('ROLE_USER') and not is_granted('ROLE_ADMIN')`.

### Réponses d'erreur

| Code | Message | Cause |
|---|---|---|
| `401` | `Invalid credentials.` | Email inconnu ou mot de passe incorrect |
| `401` | `This account is deactivated.` | Identifiants corrects, mais compte désactivé |
| `401` | `JWT Token not found` | Pas d'en-tête `Authorization` |
| `401` | `Invalid JWT Token` | Token modifié ou mal formé |
| `401` | `Expired JWT Token` | Token plus ancien que sa durée de vie |
| `403` | — | Utilisateur connecté, mais son rôle n'autorise pas l'action |
| `405` | — | Mauvaise méthode HTTP (par exemple `GET /api/login`) |

## Gestion des comptes

Réservée à l'administrateur (`ROLE_ADMIN`) : tout autre compte reçoit `403`.

| Méthode | Route | Action |
|---|---|---|
| `GET` | `/api/users` | Lister les comptes |
| `GET` | `/api/users/{id}` | Consulter un compte |
| `POST` | `/api/users` | Créer un compte |
| `PATCH` | `/api/users/{id}` | Modifier un compte : rôles, manager, activation, mot de passe |

Il n'y a pas de suppression (`DELETE` renvoie `405`) : un compte est **désactivé**, ce qui conserve
l'historique de ses absences.

### Créer un compte

```http
POST /api/users
Authorization: Bearer <token>
Content-Type: application/ld+json

{
  "email": "lea@example.com",
  "firstName": "Léa",
  "lastName": "Roux",
  "plainPassword": "Secret123",
  "roles": [],
  "manager": "/api/users/7"
}
```

Réponse `201 Created` : le compte créé, sans aucun champ de mot de passe. Le compte reçoit aussi ses
soldes de congés de l'année en cours (voir [Soldes de congés](#soldes-de-congés)).

### Désactiver un compte

```http
PATCH /api/users/13
Authorization: Bearer <token>
Content-Type: application/merge-patch+json

{ "isActive": false }
```

Seuls les champs envoyés sont modifiés. Le compte ne peut plus se connecter (voir [Comptes désactivés](#comptes-désactivés)).

### Règles

- `plainPassword` : obligatoire à la création, 8 caractères minimum. Il est haché avant l'enregistrement
  et n'est jamais renvoyé. Au `PATCH`, il est facultatif : sans lui, le mot de passe ne change pas.
- `manager` : envoyé et renvoyé sous forme d'IRI (`/api/users/{id}`). Le manager doit être actif et avoir
  `ROLE_MANAGER`, sans créer de boucle hiérarchique ; un administrateur n'a pas de manager. Sinon : `422`.
- Un administrateur ne peut ni désactiver son propre compte ni retirer son propre `ROLE_ADMIN` (`403`) :
  la gestion des comptes ne peut pas se retrouver bloquée.
- `Content-Type` : `application/ld+json` pour `POST`, `application/merge-patch+json` pour `PATCH`
  (sinon `415`).

## Soldes de congés

Chaque salarié a un solde par année pour les types d'absence décomptés (congés payés et RTT) :
25 jours de congés payés et 10 RTT. Le solde restant vaut `acquired - taken`.

| Méthode | Route | Qui | Action |
|---|---|---|---|
| `GET` | `/api/leave_balances` | salarié, manager, RH | Ses propres soldes ; les RH voient tous les soldes. `?year=2026` filtre une année |
| `GET` | `/api/leave_balances/{id}` | son titulaire ou un RH | Consulter un solde (`403` sinon) |
| `PATCH` | `/api/leave_balances/{id}` | RH | Corriger les jours acquis (`acquired`) |

L'administrateur n'a pas accès aux soldes (`403`). Il n'y a ni création ni suppression manuelle (`405`) :
les soldes sont créés automatiquement.

```json
{
  "@id": "/api/leave_balances/28",
  "user": "/api/users/39",
  "absenceType": "/api/absence_types/17",
  "year": 2026,
  "acquired": 10,
  "taken": 1,
  "remaining": 9
}
```

### Fonctionnement

- **Attribution** : les soldes de l'année sont créés automatiquement à la création d'un compte, puis pour
  tous les comptes actifs au changement d'année (voir ci-dessous). Pas d'acquisition mensuelle ni de prorata.
- **Validation** : valider une demande décomptée retire ses jours du solde de l'année de sa date de début.
  Si le solde est insuffisant, la validation est refusée (`422`) et la demande reste en attente.
- **Annulation** : annuler une demande validée rend ses jours au solde.
- **Correction** : un RH peut corriger `acquired`, sans descendre sous les jours pris (`422`). Les jours pris
  ne changent qu'avec les validations et les annulations : `taken` n'est pas modifiable par l'API.

### Ouvrir une nouvelle année

À lancer une fois par an, au changement d'année :

```bash
php bin/console app:leave-balance:open-year 2027
```

La commande crée les soldes manquants de tous les comptes actifs (sauf l'administrateur). Elle peut être
relancée sans risque : un solde existant n'est jamais modifié.

## Tests

Lancer les tests :

```bash
php bin/phpunit
```

Les tests unitaires (`tests/Unit/`) n'ont pas besoin de base de données.

> En environnement `test`, Symfony **ne lit pas** `.env.local`. Si des tests ont besoin de la base,
> placer `DATABASE_URL` dans un fichier `.env.test.local` (ignoré par Git). Le suffixe `_test` est
> ajouté automatiquement au nom de la base (`cda_absences_test`).

Les tests sont aussi lancés automatiquement par **GitHub Actions** à chaque push et pull request
vers `dev` et `main` — voir [`.github/workflows/`](.github/workflows/).

## Documentation

| Document | Emplacement |
|---|---|
| Diagramme de classes UML | [`docs/uml/`](docs/uml/) |
| Modèle de données (MCD / MLD) | [`docs/data-model/`](docs/data-model/) |
| Règles métier | [`docs/business-rules.md`](docs/business-rules.md) |
| Matrice des droits | [`docs/rights-matrix.md`](docs/rights-matrix.md) |
| Plan de tests | [`docs/test-plan.md`](docs/test-plan.md) |
| Mémoire de synthèse | [`docs/report.pdf`](docs/report.pdf) |
| Collection Bruno | [`bruno/`](bruno/) |

Pour utiliser la collection Bruno, ouvrir le dossier `bruno/` dans [Bruno](https://www.usebruno.com/),
sélectionner l'environnement `local`, puis lancer d'abord la requête **Login**.

## Choix techniques

| Sujet | Choix | Pourquoi |
|---|---|---|
| Back-end | Symfony 8.1 + API Platform 5 | API REST documentée (OpenAPI) et sécurisée sans code d'infrastructure |
| Base de données | MySQL 8.4 + Doctrine ORM, migrations | Base demandée ; le schéma évolue uniquement par migrations |
| Authentification | JWT (lexik/jwt-authentication-bundle), durée de vie 1 h | API sans état, consommée par le front en JavaScript |
| Front-end | Twig + AssetMapper + JavaScript natif, Tailwind CSS 4 + DaisyUI 5 | Pas de Node ni de build : les pages appellent l'API avec le token |
| Tests | PHPUnit (unitaires) + collection Bruno (fonctionnels) | Voir le plan de tests |
| Erreurs | `application/problem+json` | Un seul format pour toutes les erreurs de l'API |

## Workflow Git

| Branche | Rôle |
|---|---|
| `main` | Code stable, prêt à être livré |
| `dev` | Branche d'intégration |
| `feature/*` | Une branche par fonctionnalité, fusionnée dans `dev` par une pull request relue |

Les branches `main` et `dev` sont protégées (rulesets GitHub) : pull request obligatoire avec
une approbation, CI `tests` et `branch-policy` au vert, ni force push ni suppression.
Le modèle de pull request (`.github/pull_request_template.md`) rappelle la Definition of Done.

Les messages de commit suivent la convention [Conventional Commits](https://www.conventionalcommits.org/fr/)
(`feat:`, `fix:`, `docs:`, `test:`…).

Ne jamais commiter de secrets, de clés JWT ni le fichier `.env.local`.
