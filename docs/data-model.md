# Modèle de données

## 1. Point de départ

Le modèle fourni (`request_absence.sql` / MCD `request_absence_database.loo`) contient 4 tables :

| Table | Colonnes |
|---|---|
| `users` | id, firstname, lastname, email, password, roles |
| `absence_types` | id, label, description |
| `absences` | id, users_id, absence_types_id, start_date, end_date, comment, status (PENDING, APPROVED, REJECTED, CANCELLED), created_at |
| `validations` | id, absences_id, validator_id, decision, comment, validated_at |

**Ce que nous gardons :** la séparation demande / décision (une table dédiée conserve l'historique des décisions, exigé par le cahier des charges), les 4 statuts d'une demande et les liens entre les tables.

## 2. Résumé des changements

| # | Table | Changement | Justification |
|---|---|---|---|
| 1 | users | Ajout de `manager_id` (FK vers `user`, nullable) | Le cahier des charges demande d'identifier le manager d'un salarié. Sans ce lien, impossible de limiter un manager à « son équipe » (BR-30, BR-32). Nullable : admin, RH ou salarié sans manager (BR-32, BR-68). |
| 2 | users | Ajout de `is_active` (défaut true) | Un compte n'est jamais supprimé, il est désactivé (BR-65) : l'historique de ses demandes et décisions est conservé, et un compte désactivé ne peut plus se connecter. |
| 3 | users | Ajout de `created_at` | Date de création du compte (BR-64). |
| 4 | users | Email unique (index `UNIQ_IDENTIFIER_EMAIL`), stocké en minuscules | L'email sert d'identifiant de connexion (BR-61). |
| 5 | absence_types | Ajout de `code` (unique, majuscules) | Identifiant stable pour les fixtures, le front et l'export paie ; le libellé peut changer sans casser les références (BR-71). |
| 6 | absence_types | Ajout de `deducts_from_balance` | Distingue les types décomptés du solde (congés payés) des autres (maladie) (BR-74). |
| 7 | absence_types | Ajout de `is_active` | Un type utilisé n'est pas supprimé mais désactivé, et n'est plus proposé (BR-72, BR-73). |
| 8 | absence_types | Suppression de `description` | Aucun cas d'utilisation ne l'affiche ; le libellé suffit. Ajout possible plus tard sans impact. |
| 9 | absences | `users_id` → `employee_id` | Nom explicite : on distingue l'auteur de la demande de l'auteur de la décision. |
| 10 | absences | Ajout de `days_count` (entier) | Nombre de jours ouvrés, calculé par le serveur (BR-16), stocké pour les soldes et l'export. Entier car pas de demi-journées (AS-02). |
| 11 | absences | Ajout de `updated_at` | Date du dernier changement de statut. |
| 12 | absences | `comment` limité à 255 caractères | BR-11. |
| 13 | validations → **decision** | Renommage de la table | « Validation » prête à confusion : une décision peut être un refus, et le terme entre en collision avec le composant Validator de Symfony. |
| 14 | decision | `decision` → `outcome`, `validator_id` → `decided_by_id`, `validated_at` → `decided_at` | Noms cohérents avec le renommage. `outcome` vaut APPROVED ou REJECTED (BR-36). |
| 15 | **leave_balance** *(complémentaire)* | Nouvelle table | Gestion des soldes : un solde par salarié, type et année (BR-80). Implémentée seulement si le temps le permet. |

## 3. Schéma retenu (MLD)

Conventions : tables au singulier et colonnes en `snake_case` (conventions Doctrine) ; base MySQL 8.4.

**user** (`user` est un mot réservé, Doctrine le met entre guillemets)

| Colonne | Type | Contraintes |
|---|---|---|
| id | INT | PK, auto-incrément |
| email | VARCHAR(180) | NOT NULL, UNIQUE |
| roles | JSON | NOT NULL |
| password | VARCHAR(255) | NOT NULL (hash) |
| first_name | VARCHAR(50) | NOT NULL |
| last_name | VARCHAR(50) | NOT NULL |
| is_active | BOOLEAN | NOT NULL, défaut true |
| created_at | DATETIME | NOT NULL |
| manager_id | INT | FK → user.id, NULL |

**absence_type**

| Colonne | Type | Contraintes |
|---|---|---|
| id | INT | PK |
| code | VARCHAR(20) | NOT NULL, UNIQUE |
| label | VARCHAR(100) | NOT NULL |
| deducts_from_balance | BOOLEAN | NOT NULL, défaut false |
| is_active | BOOLEAN | NOT NULL, défaut true |

**absence**

| Colonne | Type | Contraintes |
|---|---|---|
| id | INT | PK |
| employee_id | INT | FK → user.id, NOT NULL |
| absence_type_id | INT | FK → absence_type.id, NOT NULL |
| start_date | DATE | NOT NULL |
| end_date | DATE | NOT NULL, ≥ start_date (BR-12) |
| days_count | INT | NOT NULL |
| comment | VARCHAR(255) | NULL |
| status | VARCHAR(20) | NOT NULL, défaut PENDING (enum PHP `AbsenceStatus`) |
| created_at | DATETIME | NOT NULL |
| updated_at | DATETIME | NULL |

**decision**

| Colonne | Type | Contraintes |
|---|---|---|
| id | INT | PK |
| absence_id | INT | FK → absence.id, NOT NULL |
| decided_by_id | INT | FK → user.id, NOT NULL |
| outcome | VARCHAR(20) | NOT NULL (enum PHP `DecisionOutcome`) |
| comment | VARCHAR(255) | NULL (obligatoire en cas de refus, BR-37, contrôlé par le service) |
| decided_at | DATETIME | NOT NULL |

**leave_balance** *(complémentaire)*

| Colonne | Type | Contraintes |
|---|---|---|
| id | INT | PK |
| user_id | INT | FK → user.id, NOT NULL |
| absence_type_id | INT | FK → absence_type.id, NOT NULL |
| year | SMALLINT | NOT NULL |
| acquired | INT | NOT NULL |
| taken | INT | NOT NULL, défaut 0 |
| | | UNIQUE (user_id, absence_type_id, year) (BR-80) |

Le solde restant (`acquired − taken`, BR-81) est calculé, pas stocké.

## 4. Cardinalités

| Association | Cardinalités |
|---|---|
| user - encadre - user | un salarié a 0 ou 1 manager ; un manager encadre 0..n salariés |
| user - soumet - absence | un salarié soumet 0..n demandes ; une demande a exactement 1 auteur |
| absence_type - catégorise - absence | un type concerne 0..n demandes ; une demande a exactement 1 type |
| absence - reçoit - decision | une demande reçoit 0..n décisions (historique) ; une décision concerne exactement 1 demande |
| user - prend - decision | un valideur prend 0..n décisions ; une décision a exactement 1 auteur |
| user / absence_type - leave_balance | un salarié a 0..n soldes (un par type et par année) |

## 5. Choix techniques

- **Statuts en VARCHAR + enum PHP plutôt qu'un `ENUM` SQL** : les valeurs sont contrôlées par PHP (`AbsenceStatus`, `DecisionOutcome`), le schéma reste portable, et ajouter un statut ne demande pas de modifier la table.
- **Rôles en JSON dans `user`** plutôt qu'une table de rôles : 4 rôles fixes, hiérarchie définie dans `security.yaml` (BR-69) ; c'est le fonctionnement standard de Symfony.
- **Aucune suppression physique** des comptes, des types et des demandes (BR-65, BR-72 ; une demande est annulée, pas supprimée). Les clés étrangères restent donc en `RESTRICT`, sans `ON DELETE CASCADE` : l'historique ne peut pas être perdu par erreur.
- **`days_count` stocké** alors qu'il est calculable : il est figé au moment de la demande, et servira aux soldes et à l'export sans recalcul.

## 6. Hypothèses liées au modèle

- AS-02 : pas de demi-journées → `days_count`, `acquired` et `taken` sont des entiers.
- AS-05 : une demande à cheval sur deux années est comptée sur l'année de sa date de début.
- AS-08 : un compte désactivé garde ses demandes PENDING (aucun impact sur le schéma).

## 7. Schémas (MCD / MLD)

Source Looping : [`merise/mcdmld.loo`](merise/mcdmld.loo).

### MCD

| Association | Côté 0,n / 0,1 | Côté 1,1 | Clé étrangère dans le MLD |
|---|---|---|---|
| manage (réflexive) | user, manager (0,n) | user, salarié (0,1) | `user.manager_id` (nullable) |
| submit | user (0,n) | absence (1,1) | `absence.employee_id` |
| categorize | absence_type (0,n) | absence (1,1) | `absence.absence_type_id` |
| concern | absence (0,n) | decision (1,1) | `decision.absence_id` |
| make | user (0,n) | decision (1,1) | `decision.decided_by_id` |
| hold | user (0,n) | leave_balance (1,1) | `leave_balance.user_id` |
| cover | absence_type (0,n) | leave_balance (1,1) | `leave_balance.absence_type_id` |

### MLD

Notation : `id` = clé primaire, `#` = clé étrangère.

```text
user (id, email, roles, password, first_name, last_name, is_active, created_at, #manager_id)
absence_type (id, code, label, deducts_from_balance, is_active)
absence (id, start_date, end_date, days_count, comment, status, created_at, updated_at,
         #employee_id, #absence_type_id)
decision (id, outcome, comment, decided_at, #absence_id, #decided_by_id)
leave_balance (id, year, acquired, taken, #user_id, #absence_type_id)
```

Contraintes d'unicité : `user (email)`, `absence_type (code)`, `leave_balance (user_id, absence_type_id, year)`.

### Cohérence avec les migrations

Le MLD décrit le modèle cible. La migration actuelle (`Version20261201085056`) crée `user` et `absence_type` ; `absence` et `decision` arrivent avec DATA-2, `leave_balance` avec DATA-4.
