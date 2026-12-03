# Règles métier et hypothèses

Ce document fixe les règles de gestion de l'application. Chaque règle a un identifiant **BR-xx**, chaque hypothèse un identifiant **AS-xx**. Ces identifiants sont repris :

- dans le [plan de tests](test-plan.md), où chaque règle a au moins un cas de test (partie 5) ;
- dans le code (PHPDoc et commentaires), pour retrouver où une règle est appliquée.

Les numéros vont par domaine, avec des trous pour en ajouter : 01-23 demandes, 30-41 décisions, 50-55 accès, 60-69 comptes, 70-74 types d'absence, 80-92 soldes, calendrier et export, 100-105 erreurs.

**État** : ✅ implémentée · 🟡 complémentaire, non implémentée · ⛔ hors périmètre retenu.

## Sommaire

1. [Profils et cas d'utilisation](#1-profils-et-cas-dutilisation)
2. [Cycle de vie d'une demande](#2-cycle-de-vie-dune-demande)
3. [Dépôt d'une demande](#3-dépôt-dune-demande)
4. [Décisions](#4-décisions)
5. [Droits d'accès](#5-droits-daccès)
6. [Comptes utilisateurs](#6-comptes-utilisateurs)
7. [Types d'absence](#7-types-dabsence)
8. [Soldes, calendrier et export (complémentaire)](#8-soldes-calendrier-et-export-complémentaire)
9. [Erreurs de l'API](#9-erreurs-de-lapi)
10. [Hypothèses](#10-hypothèses)
11. [Priorités](#11-priorités)

---

## 1. Profils et cas d'utilisation

| Profil | Rôle | Cas d'utilisation |
|---|---|---|
| Salarié | `ROLE_USER` | Se connecter ; consulter son profil ; déposer une demande ; suivre ses demandes, leur statut et l'historique des décisions ; annuler une demande tant qu'elle n'est pas validée |
| Manager | `ROLE_MANAGER` | Tout ce que fait un salarié ; consulter les demandes de son équipe ; valider ou refuser les demandes en attente de son équipe |
| RH | `ROLE_HR` | Tout ce que fait un salarié ; consulter toutes les demandes ; valider ou refuser toute demande en attente, sauf les siennes ; annuler toute demande, y compris validée ; gérer les types d'absence ; consulter et corriger les soldes *(complémentaire)* |
| Administrateur | `ROLE_ADMIN` | Gérer les comptes (créer, modifier, désactiver) ; ne dépose ni ne traite aucune demande d'absence |

Un manager et un RH sont aussi des salariés : ils déposent leurs propres demandes, traitées par un autre valideur (BR-33, BR-34).

## 2. Cycle de vie d'une demande

```mermaid
stateDiagram-v2
    [*] --> PENDING : dépôt par le salarié
    PENDING --> APPROVED : validation (manager de l'auteur ou RH)
    PENDING --> REJECTED : refus motivé (manager de l'auteur ou RH)
    PENDING --> CANCELLED : annulation (auteur ou RH)
    APPROVED --> CANCELLED : annulation (RH)
    REJECTED --> [*]
    CANCELLED --> [*]
```

| N° | Règle | Appliquée dans | État |
|---|---|---|---|
| BR-01 | Une nouvelle demande est créée au statut PENDING. | `Absence`, `AbsenceRequestService` | ✅ |
| BR-02 | PENDING → APPROVED : validation par un valideur (BR-30). | `AbsenceStatusTransition`, `DecisionService` | ✅ |
| BR-03 | PENDING → REJECTED : refus par un valideur, avec un commentaire (BR-37). | `AbsenceStatusTransition`, `DecisionService` | ✅ |
| BR-04 | PENDING → CANCELLED : annulation par l'auteur ou par les RH. | `AbsenceVoter` (CANCEL), `AbsenceStatusTransition` | ✅ |
| BR-05 | APPROVED → CANCELLED : annulation par les RH uniquement ; l'auteur ne peut plus annuler une demande validée. | `AbsenceVoter` (CANCEL) | ✅ |
| BR-06 | REJECTED et CANCELLED sont des statuts finaux. | `AbsenceStatusTransition` | ✅ |
| BR-07 | Toute autre transition est interdite, y compris vers le même statut (422). | `AbsenceStatusTransition` | ✅ |
| BR-08 | Le statut ne change que par le service de transition, qui date le changement (`updatedAt`). | `Absence::setStatus()`, appelé seulement par `AbsenceStatusTransition` | ✅ |

## 3. Dépôt d'une demande

| N° | Règle | Appliquée dans | État |
|---|---|---|---|
| BR-10 | L'auteur est toujours l'utilisateur connecté ; il n'est jamais lu dans la requête. | `AbsenceSubmitProcessor`, `AbsenceRequestService` | ✅ |
| BR-11 | Type, date de début et date de fin sont obligatoires ; le commentaire est facultatif, 255 caractères au plus. | Contraintes de `Absence` | ✅ |
| BR-12 | La date de fin n'est pas avant la date de début (une demande d'un jour a deux dates égales). | `Absence` (`GreaterThanOrEqual`), `AbsenceRequestService` | ✅ |
| BR-13 | La date de début n'est pas dans le passé (« aujourd'hui » est autorisé, voir AS-10). | `AbsenceRequestService` | ✅ |
| BR-14 | Le type d'absence existe et est actif. | `AbsenceRequestService` | ✅ |
| BR-15 | La période ne chevauche pas une demande PENDING ou APPROVED du même salarié ; une demande REJECTED ou CANCELLED ne bloque pas. | `AbsenceRepository::findOverlapping()` | ✅ |
| BR-16 | Le nombre de jours ouvrés (`daysCount`) est calculé par le serveur : du lundi au vendredi, bornes incluses. | `WorkingDaysCalculator` | ✅ |
| BR-17 | La demande compte au moins un jour ouvré. | `AbsenceRequestService` | ✅ |
| BR-18 | Une demande porte sur des journées entières, sans heure (format `AAAA-MM-JJ`). | Colonnes `DATE_IMMUTABLE` de `Absence` | ✅ |
| BR-19 | L'administrateur ne dépose pas de demande (403). | Opération POST de `Absence` | ✅ |
| BR-20 | Une demande PENDING peut être modifiée par son auteur. | — | ⛔ Pas de PATCH : on annule puis on redépose |
| BR-21 | Seuls le type, les dates et le commentaire seraient modifiables. | — | ⛔ Voir BR-20 |
| BR-22 | Une modification réappliquerait les règles de création. | — | ⛔ Voir BR-20 |
| BR-23 | Une demande n'est jamais supprimée, elle est annulée (DELETE → 405). | Aucune opération DELETE sur `Absence` | ✅ |

## 4. Décisions

| N° | Règle | Appliquée dans | État |
|---|---|---|---|
| BR-30 | Les valideurs d'une demande sont le manager direct de l'auteur et les RH. | `AbsenceVoter` (DECIDE) | ✅ |
| BR-31 | Personne ne décide sur sa propre demande (403). | `AbsenceVoter` (DECIDE) | ✅ |
| BR-32 | La demande d'un salarié sans manager est traitée par les RH. | `AbsenceVoter` (DECIDE) | ✅ |
| BR-33 | La demande d'un manager est traitée par son propre manager, sinon par les RH. | `AbsenceVoter` (DECIDE) | ✅ |
| BR-34 | La demande d'un RH est traitée par son manager s'il en a un, sinon par un autre RH. | `AbsenceVoter` (DECIDE) | ✅ |
| BR-35 | On ne décide que sur une demande PENDING ; sinon 409. | `DecisionService` (`AbsenceAlreadyProcessedException`) | ✅ |
| BR-36 | Le résultat d'une décision est APPROVED ou REJECTED. | `DecisionOutcome` | ✅ |
| BR-37 | Le commentaire est obligatoire pour refuser ; un commentaire fait seulement d'espaces compte comme absent (422). | `DecisionService` | ✅ |
| BR-38 | La décision enregistre son auteur (l'utilisateur connecté) et sa date, fixés par le serveur. | `DecisionService` | ✅ |
| BR-39 | Une décision est immuable : ni modification ni suppression (DELETE → 405). | `Decision` (aucun setter, aucune opération d'écriture) | ✅ |
| BR-40 | L'historique des décisions d'une demande est consultable, du plus ancien au plus récent, avec les mêmes droits que la demande. | `GET /api/absences/{id}/decisions` | ✅ |
| BR-41 | Valider une demande décomptée exige un solde suffisant. | `DecisionService`, `LeaveBalanceService` | ✅ |

## 5. Droits d'accès

| N° | Règle | Appliquée dans | État |
|---|---|---|---|
| BR-50 | Toute route de l'API exige un jeton JWT, sauf la connexion (`POST /api/login`), la documentation et le point d'entrée `/api`. | `config/packages/security.yaml` | ✅ |
| BR-51 | Un salarié ne voit que ses propres demandes. | `AbsenceVoter` (VIEW), `AbsenceCollectionExtension` | ✅ |
| BR-52 | Un manager voit ses demandes et celles de son équipe directe. | `AbsenceVoter` (VIEW), `AbsenceCollectionExtension` | ✅ |
| BR-53 | Les RH voient toutes les demandes. | `AbsenceVoter` (VIEW), `AbsenceCollectionExtension` | ✅ |
| BR-54 | L'administrateur ne voit aucune demande (403). | Opérations de `Absence` | ✅ |
| BR-55 | Tous les contrôles d'accès sont faits côté serveur ; le front ne fait que masquer ce qui ne sert pas. | Voters, expressions `security` | ✅ |

Résumé des droits sur les demandes d'absence :

| Action | Salarié | Manager | RH | Admin |
|---|---|---|---|---|
| Consulter | les siennes | les siennes et celles de son équipe | toutes | — |
| Déposer | ✅ | ✅ | ✅ | — |
| Annuler une demande en attente | les siennes | les siennes | toutes | — |
| Annuler une demande validée | — | — | toutes | — |
| Valider ou refuser | — | celles de son équipe | toutes, sauf les siennes | — |
| Gérer les types d'absence | — | — | ✅ | — |
| Gérer les comptes | — | — | — | ✅ |

## 6. Comptes utilisateurs

| N° | Règle | Appliquée dans | État |
|---|---|---|---|
| BR-60 | Seul l'administrateur crée, consulte et modifie les comptes (403 sinon). | Opérations de `User` | ✅ |
| BR-61 | L'email est obligatoire, valide, unique et de 180 caractères au plus ; il est enregistré en minuscules. | `User` | ✅ |
| BR-62 | Prénom et nom sont obligatoires (un texte fait seulement d'espaces est refusé), 50 caractères au plus. | `User` | ✅ |
| BR-63 | Le mot de passe fait au moins 8 caractères ; il est haché et n'est jamais renvoyé. | `UserPasswordHasherProcessor`, `User` | ✅ |
| BR-64 | Un nouveau compte est actif ; sa date de création est fixée par le serveur. | `User::__construct()` | ✅ |
| BR-65 | Un compte n'est jamais supprimé (DELETE → 405) ; un compte désactivé ne peut plus se connecter. | `UserChecker` | ✅ |
| BR-66 | Le manager d'un compte est un compte actif ayant `ROLE_MANAGER`. | `ValidManagerValidator` | ✅ |
| BR-67 | Personne n'est son propre manager, et la chaîne hiérarchique ne forme pas de boucle. | `ValidManagerValidator` | ✅ |
| BR-68 | L'administrateur n'a pas de manager ; il n'est pas non plus manager, faute de `ROLE_MANAGER` (BR-66). | `ValidManagerValidator` | ✅ |
| BR-69 | `ROLE_MANAGER` et `ROLE_HR` héritent de `ROLE_USER` ; `ROLE_ADMIN` n'a aucun droit sur les demandes. | `role_hierarchy` dans `security.yaml` | ✅ |

## 7. Types d'absence

| N° | Règle | Appliquée dans | État |
|---|---|---|---|
| BR-70 | Seuls les RH créent et modifient les types d'absence ; tout utilisateur connecté les consulte. | Opérations de `AbsenceType` | ✅ |
| BR-71 | Le code est unique, en majuscules, chiffres et `_` (ex. `PAID_LEAVE`), et ne change plus après la création ; le libellé est obligatoire. | `AbsenceType` | ✅ |
| BR-72 | Un type n'est jamais supprimé (DELETE → 405) : il est désactivé. | Aucune opération DELETE sur `AbsenceType` | ✅ |
| BR-73 | Un type désactivé n'est plus proposé ni accepté pour une nouvelle demande. | Filtre `?isActive=true`, `AbsenceRequestService` | ✅ |
| BR-74 | `deductsFromBalance` indique si les demandes de ce type sont décomptées du solde. | `AbsenceType`, `LeaveBalanceService`, `LeaveBalanceAllocator` | ✅ |

## 8. Soldes, calendrier et export (complémentaire)

Ces règles décrivent les fonctionnalités complémentaires (API-9 à API-11). Les soldes (BR-80 à BR-87) sont implémentés par API-9 ; le calendrier partagé et l'export paie (BR-90 à BR-92) ne le sont pas.

| N° | Règle | État |
|---|---|---|
| BR-80 | Un seul solde par salarié, type d'absence et année. | ✅ `LeaveBalance` (contrainte d'unicité) |
| BR-81 | Le solde restant vaut acquis − pris, et n'est jamais négatif. | ✅ `LeaveBalance::getRemaining()`, validation de `taken` |
| BR-82 | La validation d'une demande décomptée exige un solde restant suffisant. | ✅ `LeaveBalanceService::deduct()` (422) |
| BR-83 | La validation augmente les jours pris. | ✅ `DecisionService`, `LeaveBalanceService::deduct()` |
| BR-84 | L'annulation d'une demande validée recrédite ses jours. | ✅ `AbsenceCancelProcessor`, `LeaveBalanceService::credit()` |
| BR-85 | Une demande est comptée sur l'année de sa date de début. | ✅ `LeaveBalanceService` |
| BR-86 | Les soldes sont attribués automatiquement (BR-87, AS-12). Seuls les RH peuvent corriger les jours acquis d'un solde, sans descendre sous les jours pris. | ✅ `PATCH /api/leave_balances/{id}`, pas de POST ni de DELETE |
| BR-87 | Les soldes de l'année sont créés automatiquement : à la création d'un compte, et pour tous les comptes actifs au changement d'année. L'administrateur n'en a pas (BR-19). Un solde existant n'est jamais écrasé. | ✅ `LeaveBalanceAllocator`, `UserCreateProcessor`, commande `app:leave-balance:open-year` |
| BR-90 | Le calendrier partagé montre les absences APPROVED, selon le périmètre de l'utilisateur. | 🟡 |
| BR-91 | Le calendrier n'affiche que le nom, le type et les dates. | 🟡 |
| BR-92 | L'export paie est réservé aux RH et contient les absences APPROVED du mois. | 🟡 |

## 9. Erreurs de l'API

Toutes les erreurs sont au format `application/problem+json` (`type`, `title`, `status`, `detail`), sauf les 404 de route inconnue et les 405, renvoyés par le routeur de Symfony avec les mêmes champs en `application/ld+json`.

| N° | Règle | Appliquée dans | État |
|---|---|---|---|
| BR-100 | 401 : jeton absent, invalide ou expiré, ou identifiants refusés. | `AuthenticationFailureListener` | ✅ |
| BR-101 | 403 : rôle insuffisant. | Expressions `security` des opérations | ✅ |
| BR-102 | 403 : ressource existante hors du périmètre de l'utilisateur. Choix de l'équipe : 403 plutôt que 404, car le voter ne s'applique qu'à une ressource qui existe ; un id inexistant donne 404. | Voters | ✅ |
| BR-103 | 422 : données invalides (`violations`, une par champ) ou règle métier non respectée (`detail`). | Validator, `BusinessRuleException` | ✅ |
| BR-104 | 409 : décision sur une demande déjà traitée. | `AbsenceAlreadyProcessedException` | ✅ |
| BR-105 | Aucune trace, requête SQL ni chemin de fichier dans une réponse d'erreur en production. | API Platform en `APP_ENV=prod` | ✅ |

## 10. Hypothèses

Le cahier des charges ne tranche pas ces points ; l'équipe a fait ces choix.

| N° | Hypothèse | Conséquence |
|---|---|---|
| AS-01 | Les jours fériés ne sont pas pris en compte. | Un jour férié en semaine compte comme jour ouvré. |
| AS-02 | Pas de demi-journées. | `daysCount` est un entier ; les dates n'ont pas d'heure (BR-18). |
| AS-03 | Pas de demande rétroactive, même pour un arrêt maladie. | BR-13 s'applique à tous les types ; un arrêt passé se régularise hors de l'application. |
| AS-04 | Pas de durée maximale ni de délai de prévenance. | Une demande peut commencer aujourd'hui et durer plusieurs semaines. |
| AS-05 | Une demande à cheval sur deux années compte sur l'année de sa date de début. | Utilisé par les soldes (BR-85). |
| AS-06 | Le calendrier partagé ne montre que les absences validées. | Utilisé par le calendrier (BR-90). |
| AS-07 | Mot de passe de 8 caractères minimum, sans autre règle de complexité. | BR-63. |
| AS-08 | Un compte désactivé garde ses demandes en attente ; les RH peuvent les annuler. | Rien n'est supprimé ni annulé automatiquement. |
| AS-09 | Le valideur est déterminé au moment de la décision, d'après le manager actuel de l'auteur. | Un changement de manager s'applique aux demandes déjà en attente. |
| AS-10 | « Aujourd'hui » s'évalue dans le fuseau Europe/Paris. | BR-13 ne dépend pas du fuseau du serveur. |
| AS-11 | L'administrateur ne peut ni désactiver son propre compte ni retirer son propre `ROLE_ADMIN` (403). | Il reste toujours un administrateur actif. |
| AS-12 | Les droits annuels (25 jours de congés payés, 10 RTT) sont attribués en une fois, en début d'année ou à la création du compte. | Pas d'acquisition mensuelle, de prorata ni de report : les jours restent des entiers (AS-02). |

## 11. Priorités

1. **Cœur** : connexion et JWT, dépôt et suivi des demandes, décisions, annulation, droits d'accès, types d'absence, gestion des comptes, erreurs (parties 2 à 7 et 9).
2. **Complémentaire**, si le temps le permet : soldes, puis calendrier partagé, puis export paie (partie 8).
