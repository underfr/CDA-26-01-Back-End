# Plan de tests

> Issue : TEST-1 — **document vivant**, mis à jour à chaque PR qui ajoute ou modifie des tests.
>
> Les identifiants `BR-xx` (règles) et `AS-xx` (hypothèses) renvoient à [`business-rules.md`](business-rules.md).

## Sommaire

1. [Conventions](#1-conventions)
2. [Tests unitaires (PHPUnit)](#2-tests-unitaires-phpunit)
3. [Tests fonctionnels (collection Bruno)](#3-tests-fonctionnels-collection-bruno)
4. [Revue de code](#4-revue-de-code)
5. [Couverture des règles](#5-couverture-des-règles)
6. [Synthèse](#6-synthèse)
7. [Bilan final](#7-bilan-final)
8. [Historique des mises à jour](#8-historique-des-mises-à-jour)

---

## 1. Conventions

| Élément | Convention |
|---|---|
| Types de cas | **Nominal** : cas normal · **Limite** : valeur à la frontière d'une règle · **Erreur** : la règle doit refuser |
| Statut | `À faire` · `OK` · `KO` · `Non réalisé` (fonctionnalité non développée, voir partie 7) |
| Tests unitaires | PHPUnit, structure Arrange / Act / Assert, aucune base de données : les dépendances sont remplacées par des doublures |
| Date du jour | Horloge injectée (`ClockInterface`) ; dans les tests, `MockClock` fixée au mardi 01/12/2026 (Europe/Paris) |
| Calendrier de référence | lun. 07/12, ven. 11/12, sam. 12/12, dim. 13/12, lun. 14/12, ven. 18/12, mer. 30/12/2026, ven. 01/01/2027 |
| Équipe de test | M1 manage E1 et E2 ; M2 manage E3 ; M2 est le manager de M1 ; HR1 et HR2 sont RH ; ADM est administrateur |
| Données communes | Salarié E1 connecté ; type `PAID_LEAVE` actif ; demande A1 de E1 au statut `PENDING` ; valideur M1 |
| Nommage des tests | Méthodes en anglais, qui décrivent le cas (ex. `testRejectWithoutCommentThrowsException`) |
| Tests fonctionnels | Collection Bruno (`bruno/`), sur une base chargée avec les fixtures ; les comptes E1, M1, HR1, ADM… sont ceux des fixtures |
| Revue de code | Règles vérifiées par lecture du code, car elles ne se testent pas automatiquement |

---

## 2. Tests unitaires (PHPUnit)

### 2.1 `WorkingDaysCalculator` — API-3 / TEST-2

**Doublures :** Aucune (classe pure)

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-WD-01 | BR-16 | Nominal | Semaine complète | lun. 07/12/2026 → ven. 11/12/2026 | 5 | OK |  |
| UT-WD-02 | BR-16 | Limite | Un seul jour ouvré | lun. 07/12 → lun. 07/12 | 1 | OK |  |
| UT-WD-03 | BR-17 | Limite | Week-end uniquement | sam. 12/12 → dim. 13/12 | 0 | OK |  |
| UT-WD-04 | BR-16 | Nominal | Période qui enjambe un week-end | ven. 11/12 → lun. 14/12 | 2 | OK |  |
| UT-WD-05 | BR-16 | Nominal | Deux semaines | lun. 07/12 → ven. 18/12 | 10 | OK |  |
| UT-WD-06 | BR-12 | Erreur | Fin avant début | ven. 11/12 → lun. 07/12 | Exception InvalidArgumentException | OK |  |
| UT-WD-07 | AS-01 | Limite | Jour férié compté comme ouvré (documente l'hypothèse) | mer. 30/12/2026 → ven. 01/01/2027 | 3 (le 1er janvier est compté) | OK |  |

### 2.2 `AbsenceRequestService` — API-2 / TEST-2

**Doublures :** Mock AbsenceRepository ; MockClock 01/12/2026 ; WorkingDaysCalculator réel ou stub

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-AR-01 | BR-01, BR-10, BR-16 | Nominal | Demande valide | 07/12 → 11/12, aucun chevauchement | Demande créée : statut PENDING, auteur = E1, daysCount = 5 | OK |  |
| UT-AR-02 | BR-12 | Erreur | Date de fin avant date de début | 11/12 → 07/12 | BusinessRuleException, aucune demande créée | OK |  |
| UT-AR-03 | BR-12 | Limite | Début = fin | 07/12 → 07/12 | Acceptée, daysCount = 1 | OK |  |
| UT-AR-04 | BR-13, AS-03 | Erreur | Début dans le passé | 30/11 → 02/12 | BusinessRuleException | OK |  |
| UT-AR-05 | BR-13 | Limite | Début aujourd'hui | 01/12 → 01/12 | Acceptée | OK |  |
| UT-AR-06 | BR-14, BR-73 | Erreur | Type d'absence inactif | Type isActive = false | BusinessRuleException | OK |  |
| UT-AR-07 | BR-15 | Erreur | Chevauchement avec une demande existante | Le repository renvoie 1 demande | BusinessRuleException | OK |  |
| UT-AR-08 | BR-15 | Nominal | Le contrôle porte sur les bons statuts | Aucun chevauchement | Repository appelé avec E1 et les statuts [PENDING, APPROVED] | OK |  |
| UT-AR-09 | BR-17 | Erreur | Week-end uniquement | 12/12 → 13/12 | BusinessRuleException | OK |  |
| UT-AR-10 | BR-01, BR-16 | Erreur | Valeurs envoyées par le client ignorées | Statut APPROVED et daysCount = 99 envoyés | Statut PENDING, daysCount = 5 | OK |  |
| UT-AR-11 | BR-20, BR-22 | Nominal | Modification d'une demande PENDING par son auteur | Nouvelles dates 07/12 → 08/12 | daysCount recalculé à 2 ; repository appelé en excluant la demande modifiée | Non réalisé | Pas de modification de demande (BR-20 à 22) : on annule puis on redépose |
| UT-AR-12 | BR-20 | Erreur | Modification d'une demande APPROVED | Demande validée | BusinessRuleException, demande inchangée | Non réalisé | Pas de modification de demande (BR-20 à 22) : on annule puis on redépose |
| UT-AR-13 | BR-13, AS-10 | Limite | « Aujourd'hui » évalué à l'heure de Paris | MockClock 01/12/2026 23:30 UTC (= 02/12 00:30 à Paris) ; début 01/12 | BusinessRuleException (le 01/12 est déjà passé à Paris) | OK |  |
| UT-AR-14 | AS-04 | Limite | Demande très longue | 07/12/2026 → 26/03/2027 | Acceptée (pas de durée maximale) | OK |  |

### 2.3 `AbsenceStatusTransition` — API-5 / TEST-3

**Doublures :** MockClock ; data provider

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-ST-01 | BR-02 | Nominal | Valider | PENDING → APPROVED | Statut changé, updatedAt = maintenant | OK |  |
| UT-ST-02 | BR-03 | Nominal | Refuser | PENDING → REJECTED | Statut changé | OK |  |
| UT-ST-03 | BR-04 | Nominal | Annuler une demande en attente | PENDING → CANCELLED | Statut changé | OK |  |
| UT-ST-04 | BR-05 | Nominal | Annuler une demande validée | APPROVED → CANCELLED | Statut changé | OK |  |
| UT-ST-05 | BR-07 | Erreur | Refuser une demande validée | APPROVED → REJECTED | InvalidStatusTransitionException, statut inchangé | OK |  |
| UT-ST-06 | BR-07 | Erreur | Repasser en attente | APPROVED → PENDING | Exception, statut inchangé | OK |  |
| UT-ST-07 | BR-06 | Erreur | Sortir de REJECTED | REJECTED → APPROVED / CANCELLED / PENDING | Exception dans les 3 cas | OK |  |
| UT-ST-08 | BR-06 | Erreur | Sortir de CANCELLED | CANCELLED → APPROVED / REJECTED / PENDING | Exception dans les 3 cas | OK |  |
| UT-ST-09 | BR-07 | Erreur | Transition vers le même statut | PENDING / APPROVED / REJECTED / CANCELLED → même statut | Exception dans les 4 cas | OK |  |

### 2.4 `DecisionService` — API-6 / TEST-3

**Doublures :** Mock EntityManagerInterface ; MockClock ; AbsenceStatusTransition réel

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-DE-01 | BR-02, BR-36, BR-38 | Nominal | Validation | APPROVED, sans commentaire | Decision créée (decidedBy = M1, decidedAt = maintenant, APPROVED) ; A1 passe APPROVED ; décision ajoutée à l'historique ; persist() appelé 1 fois | OK |  |
| UT-DE-02 | BR-03, BR-37 | Nominal | Refus avec commentaire | REJECTED, « Période chargée » | Decision créée avec le commentaire, A1 passe REJECTED | OK |  |
| UT-DE-03 | BR-37 | Erreur | Refus sans commentaire | REJECTED, commentaire null | BusinessRuleException ; persist() jamais appelé ; A1 reste PENDING | OK |  |
| UT-DE-04 | BR-37 | Limite | Refus avec un commentaire composé d'espaces | REJECTED, "   " | Même résultat qu'UT-DE-03 | OK |  |
| UT-DE-05 | BR-37 | Limite | Validation sans commentaire | APPROVED, null | Acceptée | OK |  |
| UT-DE-06 | BR-35, BR-104 | Erreur | Décision sur une demande déjà validée | A1 en APPROVED | Exception (409 côté API), aucune Decision créée | OK |  |
| UT-DE-07 | BR-35 | Erreur | Décision sur une demande annulée | A1 en CANCELLED | Exception, aucune Decision créée | OK |  |
| UT-DE-08 | BR-41, BR-82 | Erreur | Solde insuffisant *(complémentaire)* | Solde restant 2, daysCount 5 | Exception, A1 reste PENDING | OK |  |

### 2.5 `AbsenceVoter` — SEC-3 / TEST-4

**Doublures :** Mock TokenInterface ; mock AccessDecisionManagerInterface ; User / Absence en mémoire

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-VO-01 | BR-51 | Nominal | VIEW : E1 consulte sa propre demande | E1 → demande de E1 | GRANTED | OK |  |
| UT-VO-02 | BR-51 | Erreur | VIEW : un salarié consulte la demande d'un collègue | E2 → demande de E1 | DENIED | OK |  |
| UT-VO-03 | BR-52 | Nominal | VIEW : le manager consulte la demande de son équipe | M1 → demande de E1 | GRANTED | OK |  |
| UT-VO-04 | BR-52 | Erreur | VIEW : un manager d'une autre équipe | M2 → demande de E1 | DENIED | OK |  |
| UT-VO-05 | BR-53 | Nominal | VIEW : RH | HR1 → demande de E1 | GRANTED | OK |  |
| UT-VO-06 | BR-54 | Erreur | VIEW : administrateur | ADM → demande de E1 | DENIED | OK |  |
| UT-VO-07 | BR-100 | Erreur | VIEW : utilisateur anonyme | Aucun utilisateur dans le token | DENIED | OK |  |
| UT-VO-08 | BR-04 | Nominal | CANCEL : l'auteur annule sa demande en attente | E1 → sa demande PENDING | GRANTED | OK |  |
| UT-VO-09 | BR-04, BR-05 | Erreur | CANCEL : l'auteur annule sa demande validée | E1 → sa demande APPROVED | DENIED | OK |  |
| UT-VO-10 | BR-05 | Nominal | CANCEL : RH annule une demande validée | HR1 → demande APPROVED de E1 | GRANTED | OK |  |
| UT-VO-11 | BR-04 | Erreur | CANCEL : le manager annule la demande de son équipe | M1 → demande PENDING de E1 | DENIED | OK |  |
| UT-VO-12 | BR-30 | Nominal | DECIDE : le manager de l'auteur | M1 → demande de E1 | GRANTED | OK |  |
| UT-VO-13 | BR-30 | Erreur | DECIDE : un manager d'une autre équipe | M2 → demande de E1 | DENIED | OK |  |
| UT-VO-14 | BR-31 | Erreur | DECIDE : un manager sur sa propre demande | M1 → demande de M1 | DENIED | OK |  |
| UT-VO-15 | BR-33 | Nominal | DECIDE : le manager d'un manager | M2 → demande de M1 | GRANTED | OK |  |
| UT-VO-16 | BR-30 | Nominal | DECIDE : RH | HR1 → demande de E1 | GRANTED | OK |  |
| UT-VO-17 | BR-31, BR-34 | Limite | DECIDE : RH sur sa propre demande, puis un autre RH | HR1 → demande de HR1, puis HR2 → demande de HR1 | DENIED, puis GRANTED | OK |  |
| UT-VO-18 | BR-32 | Limite | DECIDE : salarié sans manager | HR1 → demande d'un salarié sans manager | GRANTED | OK |  |
| UT-VO-19 | BR-30 | Erreur | DECIDE : un salarié | E2 → demande de E1 | DENIED | OK |  |
| UT-VO-20 | — | Limite | Attribut non géré | E1 → attribut ABSENCE_FOO | ABSTAIN (le voter ne se prononce pas) | OK |  |
| UT-VO-21 | BR-30, AS-09 | Limite | DECIDE : changement de manager | Le manager de E1 passe de M1 à M2, puis M1 et M2 → demande PENDING de E1 | M1 : DENIED, M2 : GRANTED | OK |  |

### 2.6 `UserChecker et entités` — SEC-1 / DATA-1 / DATA-2

**Doublures :** Aucune

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-US-01 | BR-64 | Nominal | Nouveau User | new User() | isActive() = true, getCreatedAt() entre avant et après l'appel | OK|  |
| UT-US-02 | — | Nominal | Rôle de base | new User() sans rôle | getRoles() contient ROLE_USER | OK |  |
| UT-US-03 | BR-65 | Erreur | Connexion d'un compte désactivé | isActive = false | checkPostAuth() lève CustomUserMessageAccountStatusException, message « This account is deactivated. » | OK |  |
| UT-US-04 | BR-65 | Nominal | Connexion d'un compte actif | isActive = true | checkPostAuth() ne lève aucune exception | OK |  |
| UT-US-05 | BR-65 | Limite | Pas de blocage avant la vérification du mot de passe | isActive = false | checkPreAuth() ne lève aucune exception (pas d'énumération de comptes) | OK |  |
| UT-US-06 | — | Limite | Utilisateur qui n'est pas un App\Entity\User | InMemoryUser | checkPostAuth() ne lève aucune exception | OK |  |
| UT-AB-01 | BR-01 | Nominal | Nouvelle Absence | new Absence() | Statut PENDING, createdAt renseigné | OK |  |

### 2.7 `UserPasswordHasherProcessor` — SEC-5

**Doublures :** Mock UserPasswordHasherInterface ; mock du processor de persistance décoré

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-PW-01 | BR-63 | Nominal | Création avec un mot de passe | plainPassword = "Secret123" | password = valeur renvoyée par le hasher ; hasher appelé 1 fois | OK |  |
| UT-PW-02 | BR-63 | Nominal | Mot de passe en clair effacé | plainPassword = "Secret123" | Après traitement, plainPassword = null | OK |  |
| UT-PW-03 | BR-63 | Limite | Mise à jour sans mot de passe | plainPassword = null, password déjà haché | Hasher jamais appelé, password inchangé | OK |  |
| UT-PW-04 | — | Nominal | Délégation à la persistance | Utilisateur valide | Le processor de persistance décoré est appelé 1 fois | OK |  |

### 2.8 `ValidManagerValidator` — SEC-5

**Doublures :** ConstraintValidatorTestCase (contexte de validation fourni par Symfony)

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-MG-01 | BR-66 | Nominal | Manager valide | Manager actif avec ROLE_MANAGER | Aucune violation | OK |  |
| UT-MG-02 | BR-32 | Limite | Pas de manager | manager = null | Aucune violation | OK |  |
| UT-MG-03 | BR-66 | Erreur | Manager désactivé | Manager avec isActive = false | 1 violation | OK |  |
| UT-MG-04 | BR-66 | Erreur | Manager sans le rôle | Manager sans ROLE_MANAGER | 1 violation | OK |  |
| UT-MG-05 | BR-67 | Erreur | Être son propre manager | A.manager = A | 1 violation | OK |  |
| UT-MG-06 | BR-67 | Erreur | Boucle directe | B manage A ; on affecte A comme manager de B | 1 violation | OK |  |
| UT-MG-07 | BR-67 | Limite | Boucle indirecte | B manage A, C manage B ; on affecte A comme manager de C | 1 violation | OK |  |
| UT-MG-08 | BR-68 | Erreur | L'administrateur a un manager | Utilisateur ROLE_ADMIN avec un manager | 1 violation | OK |  |

### 2.9 `LeaveBalanceService` — API-9 / TEST-5 *(complémentaire)*

**Doublures :** Mock LeaveBalanceRepository

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-LB-01 | BR-82 | Nominal | Solde suffisant | Restant 10, demande 5 | Accepté | OK |  |
| UT-LB-02 | BR-82 | Limite | Solde exactement égal | Restant 5, demande 5 | Accepté, restant = 0 | OK |  |
| UT-LB-03 | BR-81, BR-82 | Erreur | Solde insuffisant | Restant 2, demande 5 | Exception, taken inchangé | OK |  |
| UT-LB-04 | BR-74 | Nominal | Type non décompté | Type sans deductsFromBalance, aucun solde | Aucun contrôle, taken inchangé | OK |  |
| UT-LB-05 | BR-83 | Nominal | Validation | taken 3, demande 5 | taken = 8 | OK |  |
| UT-LB-06 | BR-84 | Nominal | Annulation d'une demande validée | taken 8, demande 5 | taken = 3 | OK |  |
| UT-LB-07 | BR-85, AS-05 | Limite | Demande à cheval sur deux années | 30/12/2026 → 01/01/2027 | Recherche du solde 2026 | OK |  |
| UT-LB-08 | BR-80 | Erreur | Aucun solde pour l'année | Le repository renvoie null | Exception | OK |  |

### 2.10 `PayrollExporter` — API-11 *(complémentaire)*

**Doublures :** Stub AbsenceRepository

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-PE-01 | BR-92 | Nominal | Sélection des absences du mois | Export de décembre 2026 | Repository appelé avec la période 01/12/2026 – 31/12/2026 et le statut APPROVED | À faire |  |
| UT-PE-02 | BR-92 | Nominal | Contenu du CSV | 2 absences validées | Ligne d'en-tête + 2 lignes : salarié, type, début, fin, nombre de jours | À faire |  |
| UT-PE-03 | BR-92 | Limite | Mois sans absence | Le repository renvoie une liste vide | Ligne d'en-tête seule | À faire |  |
| UT-PE-04 | BR-92 | Limite | Caractères spéciaux | Nom « Lefèvre; Martin » | Valeur entourée de guillemets, le CSV reste lisible | À faire |  |

### 2.11 `MeProvider` — API-0

**Doublures :** Stub Security

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-ME-01 | — | Nominal | Utilisateur connecté | Security::getUser() renvoie un User | provide() renvoie ce même utilisateur (assertSame) | OK |  |
| UT-ME-02 | BR-50 | Erreur | Aucun utilisateur connecté | Security::getUser() renvoie null | provide() lève AccessDeniedException | OK |  |

### 2.12 `AbsenceCancelProcessor` — API-7

**Doublures :** Mock EntityManagerInterface ; MockClock ; AbsenceStatusTransition réel

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-CA-01 | BR-04 | Nominal | Annulation d'une demande en attente | A1 en PENDING | A1 passe CANCELLED, updatedAt = maintenant ; flush() appelé 1 fois | OK |  |
| UT-CA-02 | BR-06 | Erreur | Annulation d'une demande refusée | A1 en REJECTED | InvalidStatusTransitionException ; flush() jamais appelé | OK |  |
| UT-CA-03 | BR-84 | Nominal | Annulation d'une demande validée *(complémentaire)* | A1 en APPROVED, 5 jours de congés payés, solde : 5 pris | A1 passe CANCELLED ; le solde repasse à 0 pris | OK |  |

### 2.13 `AbsenceType` — API-1

**Doublures :** aucune ; Validator construit sans base (`validateProperty()`, la contrainte UniqueEntity n'est pas exécutée)

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-AT-01 | BR-71 | Nominal | Code valide | `PAID_LEAVE_2` | Aucune violation | OK |  |
| UT-AT-02 | BR-71 | Erreur | Code invalide | `paid leave`, `rtt`, `2_DAYS`, vide, 21 caractères | Au moins une violation dans les 5 cas | OK |  |
| UT-AT-03 | BR-71 | Erreur | Libellé fait seulement d'espaces | `"   "` | 1 violation | OK |  |

### 2.14 `AuthenticationFailureListener` — SEC-2

**Doublures :** aucune ; événements du bundle JWT construits à la main

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-AF-01 | BR-100 | Erreur | Un 401 du bundle JWT est mis au format des autres erreurs | Mauvais mot de passe, token absent, invalide, expiré | 401, `application/problem+json`, `WWW-Authenticate: Bearer`, `detail` = message d'origine, dans les 4 cas | OK |  |

### 2.15 `LeaveBalanceAllocator` — API-9 *(complémentaire)*

**Doublures :** Stubs AbsenceTypeRepository et LeaveBalanceRepository ; stub EntityManagerInterface qui enregistre les soldes persistés ; mock AbsenceTypeRepository pour UT-LA-04

| N° | Règle | Type | Scénario | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|
| UT-LA-01 | BR-87, AS-12 | Nominal | Attribution à un salarié | E1, année 2026, aucun solde | 2 soldes créés : PAID_LEAVE 25 et RTT 10, taken 0 | OK |  |
| UT-LA-02 | BR-87, BR-19 | Erreur | Pas de solde pour l'administrateur | ADM | Aucun solde créé | OK |  |
| UT-LA-03 | BR-87 | Limite | Solde déjà existant | E1 a déjà son solde PAID_LEAVE 2026 | Seul le solde RTT est créé, l'existant n'est pas modifié | OK |  |
| UT-LA-04 | BR-74 | Nominal | Seuls les types décomptés et actifs sont recherchés | — | Le repository est interrogé avec deductsFromBalance = true et isActive = true : SICK_LEAVE, UNPAID_LEAVE et les types désactivés sont écartés par la requête | OK |  |
| UT-LA-05 | BR-87, AS-12 | Limite | Type décompté sans droit annuel défini | Types PAID_LEAVE et OTHER_DEDUCTED | Seul le solde PAID_LEAVE est créé | OK |  |

---

## 3. Tests fonctionnels (collection Bruno)

Ces tests couvrent les règles qui dépendent du framework (firewall, sérialisation, validation, requêtes SQL) et ne se testent donc pas en unitaire. FT-29 est vérifié **manuellement**, les autres par la collection Bruno.

### 3.1 Socle

| N° | Règle | Type | Compte | Requête | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|---|
| FT-01 | BR-50, BR-100 | Erreur | Aucun token | `GET /api/absences` | — | 401 | OK | Collection Bruno |
| FT-02 | BR-100 | Erreur | Token expiré ou modifié | `GET /api/absences` | — | 401 | OK | Collection Bruno |
| FT-03 | BR-65 | Erreur | — | `POST /api/login` | Compte désactivé des fixtures | 401, connexion refusée | OK | Vérifié avec curl (E5) |
| FT-04 | BR-11 | Erreur | E1 | `POST /api/absences` | Sans endDate | 422, violation sur endDate | OK | Collection Bruno |
| FT-05 | BR-11 | Limite | E1 | `POST /api/absences` | Commentaire de 256 caractères | 422, violation sur comment | OK | Collection Bruno |
| FT-06 | BR-15 | Erreur | E1 | `POST /api/absences` | Période qui chevauche une demande APPROVED de E1 | 422 | OK | Collection Bruno |
| FT-07 | BR-15 | Limite | E1 | `POST /api/absences` | Période qui chevauche une demande REJECTED de E1 | 201 | OK | Collection Bruno |
| FT-08 | BR-19, BR-69, BR-101 | Erreur | ADM | `POST /api/absences` | Demande valide | 403 | OK | Collection Bruno |
| FT-09 | BR-21 | Erreur | E1 | `PATCH /api/absences/{id}` | Corps : "status": "APPROVED" | 200, statut toujours PENDING | Non réalisé | Pas de PATCH sur une demande (405) : voir BR-20 à 22 |
| FT-10 | BR-23 | Erreur | E1 | `DELETE /api/absences/{id}` | Sa propre demande | 405 | OK | Collection Bruno |
| FT-11 | BR-39 | Erreur | HR1 | `DELETE /api/decisions/{id}` | Décision existante | 405 | OK | Collection Bruno |
| FT-12 | BR-40 | Nominal | E1 | `GET /api/absences/{id}/decisions` | Demande traitée | 200, décisions triées par decidedAt croissant | OK | Collection Bruno |
| FT-13 | BR-51, BR-102 | Erreur | E2 | `GET /api/absences/{id}` | Demande de E1 | 403 (choix de l'équipe, BR-102) | OK | Collection Bruno |
| FT-14 | BR-51 | Nominal | E1 | `GET /api/absences` | Fixtures | Uniquement les demandes de E1 | OK | Collection Bruno |
| FT-15 | BR-52 | Nominal | M1 | `GET /api/absences` | Fixtures | Uniquement les demandes de M1, E1 et E2 | OK | Collection Bruno |
| FT-16 | BR-53 | Nominal | HR1 | `GET /api/absences` | Fixtures | Toutes les demandes | OK | Collection Bruno |
| FT-17 | BR-54, BR-69 | Erreur | ADM | `GET /api/absences` | Fixtures | 403 | OK | Collection Bruno |
| FT-18 | BR-60, BR-101 | Erreur | E1 | `POST /api/users` | Compte valide | 403 | OK | Vérifié avec curl |
| FT-19 | BR-61 | Erreur | ADM | `POST /api/users` | Email déjà utilisé | 422, violation sur email | OK | Vérifié avec curl |
| FT-20 | BR-62, AS-07 | Erreur | ADM | `POST /api/users` | firstName = "   ", mot de passe de 7 caractères | 422, 2 violations | OK | Vérifié avec curl |
| FT-21 | BR-63 | Nominal | ADM | `GET /api/users/{id}` | Compte existant | 200, aucun champ password ni plainPassword | OK | Vérifié avec curl |
| FT-22 | BR-70, BR-101 | Erreur | E1 | `POST /api/absence_types` | Type valide | 403 | OK | Collection Bruno |
| FT-23 | BR-71 | Erreur | HR1 | `POST /api/absence_types` | code = "paid leave" | 422, violation sur code | OK | Collection Bruno |
| FT-24 | BR-72 | Erreur | HR1 | `DELETE /api/absence_types/{id}` | Type existant | 405 | OK | Collection Bruno |
| FT-25 | BR-73 | Nominal | E1 | `GET /api/absence_types?isActive=true` | Fixtures (1 type inactif) | Le type inactif n'apparaît pas | OK | Collection Bruno |
| FT-26 | BR-103 | Erreur | E1 | `POST /api/absences` | Dates inversées | 422 au format problem+json, avec la liste des violations | OK | Collection Bruno |
| FT-27 | BR-104 | Erreur | M1 | `POST /api/absences/{id}/decision` | Demande déjà APPROVED | 409 | OK | Collection Bruno |
| FT-28 | AS-08 | Nominal | ADM puis HR1 | `PATCH /api/users/{id}, puis POST /api/absences/{id}/cancel` | Désactiver E3, puis annuler sa demande PENDING | Demande toujours présente ; annulation 200 | OK | Vérifié en HTTP : E3 désactivé (200), sa demande reste PENDING, annulée par HR1 (200), E3 ne se connecte plus (401) |
| FT-29 | BR-105 | Erreur | E1 | `Requête qui provoque une erreur serveur` | APP_ENV=prod | Ni trace, ni SQL, ni chemin de fichier dans la réponse | OK | Vérifié manuellement : APP_ENV=prod, base coupée → 500 « Internal Server Error », sans trace, SQL ni chemin |
| FT-34 | BR-63 | Nominal | E1 | `GET /api/me` | Fixtures | 200 : id, email, roles, firstName, lastName, managerName ; ni password ni plainPassword | OK | Vérifié avec curl |
| FT-35 | BR-50, BR-100 | Erreur | Aucun token | `GET /api/me` | — | 401 « JWT Token not found » | OK | Vérifié avec curl |
| FT-36 | BR-63 | Nominal | ADM, puis le nouveau compte | `POST /api/users`, puis `POST /api/login` | Compte valide avec plainPassword | 201 sans password ni plainPassword ; le nouveau compte se connecte | OK | Vérifié avec curl |
| FT-37 | BR-65 | Nominal | ADM, puis le compte modifié | `PATCH /api/users/{id}`, puis `POST /api/login` | {"isActive": false} | 200, isActive = false, autres champs inchangés ; connexion refusée (401 « This account is deactivated. ») | OK | Vérifié avec curl |
| FT-38 | BR-65 | Erreur | ADM | `DELETE /api/users/{id}` | Compte existant | 405 | OK | Vérifié avec curl |
| FT-39 | BR-66, BR-67 | Erreur | ADM | `PATCH /api/users/{id}` | manager = un compte RH, puis un manager qui crée une boucle | 422, violation sur manager | OK | Vérifié avec curl |
| FT-40 | AS-11 | Erreur | ADM | `PATCH /api/users/{id}` | Son propre compte, {"isActive": false} | 403 « An administrator cannot deactivate their own account or remove their own ROLE_ADMIN. » | OK | Vérifié avec curl |
| FT-41 | AS-11 | Erreur | ADM | `PATCH /api/users/{id}` | Son propre compte, {"roles": []} | 403, ROLE_ADMIN conservé | OK | Vérifié avec curl |

### 3.2 Complémentaire

| N° | Règle | Type | Compte | Requête | Données / préconditions | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|---|---|---|
| FT-30 | BR-86, BR-101 | Erreur | E1 | `PATCH /api/leave_balances/{id}` | Son propre solde | 403 | OK | Vérifié avec curl |
| FT-31 | BR-90, BR-91, AS-06 | Nominal | M1 | `GET /api/calendar?from=2026-12-01&to=2026-12-31` | Fixtures | Uniquement les absences APPROVED de l'équipe ; champs nom, type et dates seulement | À faire |  |
| FT-32 | BR-92, BR-101 | Erreur | E1 | `GET /api/exports/payroll?month=2026-12` | — | 403 | À faire |  |
| FT-33 | BR-92 | Nominal | HR1 | `GET /api/exports/payroll?month=2026-12` | Fixtures | 200, Content-Type text/csv | À faire |  |
| FT-42 | BR-87 | Nominal | ADM, puis le nouveau compte | `POST /api/users`, puis `GET /api/leave_balances` | Compte valide | Le nouveau compte a 2 soldes de l'année : 25 et 10 jours | OK | Vérifié avec curl |
| FT-43 | BR-86 | Erreur | HR1 | `POST /api/leave_balances` | Solde valide | 405 : pas de création manuelle | OK | Vérifié avec curl |
| FT-44 | BR-82, BR-83, BR-84 | Nominal | E3, M2, HR1 | `POST /api/absences`, puis `POST /api/absences/{id}/decision`, puis `POST /api/absences/{id}/cancel` | E3 : 2 jours de congés payés restants en 2026, solde 2027 ouvert | Demande de 5 jours en 2026 refusée (422, reste PENDING, solde inchangé) ; demande 2027 validée (5 jours pris), puis annulée (0 pris) | OK | Vérifié avec curl : cycle complet, critère d'acceptation d'API-9 |
| FT-45 | BR-81, BR-86 | Erreur | HR1 | `PATCH /api/leave_balances/{id}` | Solde d'E3 (23 pris), acquired = 20, puis acquired = 26 avec taken = 0 | 422 ; puis 200 avec taken inchangé (le champ n'est pas modifiable) | OK | Vérifié avec curl |
| FT-46 | BR-54 | Nominal | E1, HR1, ADM | `GET /api/leave_balances` | Soldes 2026 et 2027 | E1 : ses 4 soldes seulement ; HR1 : tous les soldes ; ADM : 403 | OK | Vérifié avec curl |

---

## 4. Revue de code

| N° | Règle | Vérification | Résultat attendu | Statut | Obtenu |
|---|---|---|---|---|---|
| RV-01 | BR-08 | Rechercher « setStatus( » dans src/ | Appelé uniquement dans AbsenceStatusTransition (et défini dans l'entité) | OK | Seul appel : AbsenceStatusTransition::apply() |
| RV-02 | BR-18, AS-02 | Mapping Doctrine de startDate et endDate | Type date_immutable (sans heure) | OK | Types::DATE_IMMUTABLE sur startDate et endDate |
| RV-03 | BR-55 | Options security des opérations API Platform ; extension Doctrine sur les collections | Aucune opération exposée sans contrôle d'accès | OK | Expressions security ou voters sur chaque opération ; access_control exige un JWT sur /api ; AbsenceCollectionExtension filtre les listes |
| RV-04 | AS-08 | Listeners et subscribers liés à User | Aucun traitement ne modifie les absences quand un compte est désactivé | OK | Aucun listener sur User ; la désactivation ne touche pas aux demandes (voir FT-28) |

---

## 5. Couverture des règles

Critère d'acceptation de TEST-1 : **chaque règle a au moins un cas de test.** Une règle est couverte dès qu'un test cite son identifiant dans sa colonne « Règle ».

| Règle | Intitulé | Couverte par |
|---|---|---|
| BR-01 | Nouvelle demande créée au statut PENDING | UT-AR-01, UT-AR-10, UT-AB-01 |
| BR-02 | PENDING → APPROVED par un valideur | UT-ST-01, UT-DE-01 |
| BR-03 | PENDING → REJECTED par un valideur | UT-ST-02, UT-DE-02 |
| BR-04 | PENDING → CANCELLED par l'auteur ou les RH | UT-ST-03, UT-VO-08, UT-VO-09, UT-VO-11, UT-CA-01 |
| BR-05 | APPROVED → CANCELLED par les RH uniquement | UT-ST-04, UT-VO-09, UT-VO-10 |
| BR-06 | REJECTED et CANCELLED sont finaux | UT-ST-07, UT-ST-08, UT-CA-02 |
| BR-07 | Toute autre transition est interdite | UT-ST-05, UT-ST-06, UT-ST-09 |
| BR-08 | Statut modifié uniquement via le service de transition | RV-01 |
| BR-10 | L'auteur est toujours l'utilisateur connecté | UT-AR-01 |
| BR-11 | Champs obligatoires, commentaire ≤ 255 caractères | FT-04, FT-05 |
| BR-12 | Date de début ≤ date de fin | UT-WD-06, UT-AR-02, UT-AR-03 |
| BR-13 | Date de début pas dans le passé | UT-AR-04, UT-AR-05, UT-AR-13 |
| BR-14 | Type d'absence existant et actif | UT-AR-06 |
| BR-15 | Pas de chevauchement avec une demande PENDING ou APPROVED | UT-AR-07, UT-AR-08, FT-06, FT-07 |
| BR-16 | daysCount calculé par le serveur | UT-WD-01, UT-WD-02, UT-WD-04, UT-WD-05, UT-AR-01, UT-AR-10 |
| BR-17 | Au moins un jour ouvré | UT-WD-03, UT-AR-09 |
| BR-18 | Journées entières, sans heure | RV-02 |
| BR-19 | L'administrateur ne dépose pas de demande | FT-08 |
| BR-20 | Modification seulement si PENDING, par l'auteur | UT-AR-11, UT-AR-12 |
| BR-21 | Seuls type, dates et commentaire sont modifiables | FT-09 |
| BR-22 | Une modification réapplique les règles de création | UT-AR-11 |
| BR-23 | Pas de suppression physique des demandes | FT-10 |
| BR-30 | Valideurs : manager de l'auteur et RH | UT-VO-12, UT-VO-13, UT-VO-16, UT-VO-19, UT-VO-21 |
| BR-31 | Pas de décision sur sa propre demande | UT-VO-14, UT-VO-17 |
| BR-32 | Salarié sans manager → traité par les RH | UT-VO-18, UT-MG-02 |
| BR-33 | Demande d'un manager → son manager, sinon RH | UT-VO-15 |
| BR-34 | Demande d'un RH → son manager, sinon un autre RH | UT-VO-17 |
| BR-35 | Décision uniquement sur une demande PENDING | UT-DE-06, UT-DE-07 |
| BR-36 | Résultat : APPROVED ou REJECTED | UT-DE-01 |
| BR-37 | Commentaire obligatoire en cas de refus | UT-DE-02 à 05 |
| BR-38 | Décision enregistrée avec valideur et date fixés par le serveur | UT-DE-01 |
| BR-39 | Décisions immuables | FT-11 |
| BR-40 | Historique visible et trié par date | FT-12 |
| BR-41 | Solde suffisant exigé pour valider *(complémentaire)* | UT-DE-08, FT-44 |
| BR-50 | JWT exigé sauf connexion et documentation | UT-ME-02, FT-01, FT-35 |
| BR-51 | Salarié : ses propres demandes | UT-VO-01, UT-VO-02, FT-13, FT-14 |
| BR-52 | Manager : ses demandes et celles de son équipe | UT-VO-03, UT-VO-04, FT-15 |
| BR-53 | RH : toutes les demandes | UT-VO-05, FT-16 |
| BR-54 | Administrateur : aucune demande | UT-VO-06, FT-17, FT-46 |
| BR-55 | Contrôles d'accès côté serveur | RV-03 |
| BR-60 | Seul l'administrateur gère les comptes | FT-18 |
| BR-61 | Email obligatoire, valide, unique, ≤ 180 caractères | FT-19 |
| BR-62 | Prénom et nom obligatoires, ≤ 50 caractères | FT-20 |
| BR-63 | Mot de passe haché, jamais renvoyé, ≥ 8 caractères | UT-PW-01 à 03, FT-21, FT-34, FT-36 |
| BR-64 | Nouveau compte actif, date de création fixée | UT-US-01 |
| BR-65 | Pas de suppression de compte ; compte désactivé = pas de connexion | UT-US-03 à 05, FT-03, FT-37, FT-38 |
| BR-66 | Manager actif et ROLE_MANAGER | UT-MG-01, UT-MG-03, UT-MG-04, FT-39 |
| BR-67 | Pas son propre manager, pas de boucle | UT-MG-05 à 07, FT-39 |
| BR-68 | L'administrateur n'a pas de manager et n'en est pas un | UT-MG-08 |
| BR-69 | Hiérarchie des rôles | FT-08, FT-17 |
| BR-70 | Seuls les RH gèrent les types d'absence | FT-22 |
| BR-71 | Code unique en majuscules, libellé obligatoire | UT-AT-01 à 03, FT-23 |
| BR-72 | Pas de suppression des types | FT-24 |
| BR-73 | Type désactivé non sélectionnable | UT-AR-06, FT-25 |
| BR-74 | deductsFromBalance indique si le solde est décompté | UT-LB-04, UT-LA-04 |
| BR-80 | Un solde par salarié, type et année *(complémentaire)* | UT-LB-08 |
| BR-81 | Solde restant = acquis − pris, jamais négatif *(complémentaire)* | UT-LB-03, FT-45 |
| BR-82 | Solde suffisant avant validation *(complémentaire)* | UT-DE-08, UT-LB-01 à 03, FT-44 |
| BR-83 | Validation : taken augmente *(complémentaire)* | UT-LB-05, UT-DE-01, FT-44 |
| BR-84 | Annulation d'une demande validée : jours recrédités *(complémentaire)* | UT-LB-06, UT-CA-03, FT-44 |
| BR-85 | Demande comptée sur l'année de sa date de début *(complémentaire)* | UT-LB-07 |
| BR-86 | Soldes attribués automatiquement ; seuls les RH corrigent les jours acquis *(complémentaire)* | FT-30, FT-43, FT-45 |
| BR-87 | Soldes créés à la création d'un compte et au changement d'année *(complémentaire)* | UT-LA-01 à 03, UT-LA-05, FT-42 |
| BR-90 | Calendrier : absences APPROVED selon le périmètre *(complémentaire)* | FT-31 |
| BR-91 | Calendrier : nom, type et dates uniquement *(complémentaire)* | FT-31 |
| BR-92 | Export paie réservé aux RH, absences APPROVED du mois *(complémentaire)* | UT-PE-01 à 04, FT-32, FT-33 |
| BR-100 | 401 : jeton absent, invalide ou expiré | UT-VO-07, UT-AF-01, FT-01, FT-02, FT-35 |
| BR-101 | 403 : rôle insuffisant | FT-08, FT-18, FT-22, FT-30, FT-32 |
| BR-102 | 403 : ressource hors périmètre (choix de l'équipe) | FT-13 |
| BR-103 | 422 : données invalides ou règle métier non respectée | FT-26 |
| BR-104 | 409 : décision sur une demande déjà traitée | UT-DE-06, FT-27 |
| BR-105 | Pas de fuite d'informations dans les erreurs | FT-29 |
| AS-01 | Jours fériés non pris en compte | UT-WD-07 |
| AS-02 | Pas de demi-journées | RV-02 |
| AS-03 | Pas de demande rétroactive | UT-AR-04 |
| AS-04 | Pas de durée maximale ni de délai de prévenance | UT-AR-14 |
| AS-05 | Demande sur deux années : année de début *(complémentaire)* | UT-LB-07 |
| AS-06 | Calendrier : absences APPROVED uniquement *(complémentaire)* | FT-31 |
| AS-07 | Mot de passe : 8 caractères minimum | FT-20 |
| AS-08 | Compte désactivé : demandes PENDING conservées | FT-28, RV-04 |
| AS-09 | Valideur évalué au moment de la décision | UT-VO-21 |
| AS-10 | Fuseau horaire Europe/Paris pour « aujourd'hui » | UT-AR-13 |
| AS-11 | L'administrateur ne peut ni désactiver son propre compte ni retirer son propre ROLE_ADMIN | FT-40, FT-41 |
| AS-12 | Droits annuels attribués en une fois, sans acquisition mensuelle ni prorata *(complémentaire)* | UT-LA-01, UT-LA-05 |

**Résultat : 84 règles et hypothèses, 84 couvertes, 0 non couverte(s).**

---

## 6. Synthèse

> Les colonnes OK / KO sont à mettre à jour à chaque exécution (le classeur Excel les calcule automatiquement).

| Catégorie | Issue | Cas | À faire | OK | KO | Non réalisé |
|---|---|---|---|---|---|---|
| `WorkingDaysCalculator` | API-3 / TEST-2 | 7 | 0 | 7 | 0 | 0 |
| `AbsenceRequestService` | API-2 / TEST-2 | 14 | 0 | 12 | 0 | 2 |
| `AbsenceStatusTransition` | API-5 / TEST-3 | 9 | 0 | 9 | 0 | 0 |
| `DecisionService` | API-6 / TEST-3 | 8 | 0 | 8 | 0 | 0 |
| `AbsenceVoter` | SEC-3 / TEST-4 | 21 | 0 | 21 | 0 | 0 |
| `UserChecker et entités` | SEC-1 / DATA-1 / DATA-2 | 7 | 0 | 7 | 0 | 0 |
| `UserPasswordHasherProcessor` | SEC-5 | 4 | 0 | 4 | 0 | 0 |
| `ValidManagerValidator` | SEC-5 | 8 | 0 | 8 | 0 | 0 |
| `LeaveBalanceService` | API-9 / TEST-5 | 8 | 0 | 8 | 0 | 0 |
| `LeaveBalanceAllocator` | API-9 | 5 | 0 | 5 | 0 | 0 |
| `PayrollExporter` | API-11 | 4 | 4 | 0 | 0 | 0 |
| `MeProvider` | API-0 | 2 | 0 | 2 | 0 | 0 |
| `AbsenceCancelProcessor` | API-7 / API-9 | 3 | 0 | 3 | 0 | 0 |
| `AbsenceType` | API-1 | 3 | 0 | 3 | 0 | 0 |
| `AuthenticationFailureListener` | SEC-2 | 1 | 0 | 1 | 0 | 0 |
| Tests fonctionnels (Bruno) | — | 46 | 3 | 42 | 0 | 1 |
| Revue de code | — | 4 | 0 | 4 | 0 | 0 |
| **Total** |  | **154** | **7** | **144** | **0** | **3** |

| Répartition (unitaires + fonctionnels) | Cas |
|---|---|
| Nominal | 55 |
| Limite | 26 |
| Erreur | 69 |
| Socle | 122 |
| Complémentaire | 28 |

---

## 7. Bilan final

> À remplir en fin de projet, après la dernière exécution des tests.

### Exécution

| Élément | Valeur |
|---|---|
| Date de la dernière exécution |  |
| Commande | `php bin/phpunit` |
| Tests exécutés |  |
| Assertions |  |
| Échecs |  |
| Erreurs |  |
| Tests ignorés |  |
| Lien vers le run GitHub Actions |  |

### Écarts avec le plan initial

Nature de l'écart : `Prévu non écrit` · `Ajouté` · `Modifié` · `Abandonné`.

| Test concerné | Nature | Date | Raison |
|---|---|---|---|
| *ex. UT-PE-04* | *Abandonné* | *jj/mm/aaaa* | *Export paie non livré, faute de temps (listé dans le mémoire)* |
| UT-US-03 / 04 | Modifié | 02/12/2026 | Contrôle déplacé dans checkPostAuth() : pas d'énumération de comptes |
| UT-US-05 / 06 | Ajouté | 02/12/2026 | Couvrir l'absence de blocage avant le mot de passe et les utilisateurs non App\Entity\User |
| UT-ME-01 / 02, FT-34 / 35 | Ajouté | 02/12/2026 | Endpoint GET /api/me (API-0), absent du plan initial |
| FT-36 à 39 | Ajouté | 02/12/2026 | Création, désactivation, suppression refusée et manager invalide vérifiés de bout en bout (SEC-5) |
| AS-11, FT-40 / 41 | Ajouté | 02/12/2026 | Décision d'équipe : l'administrateur ne peut ni se désactiver ni retirer son propre ROLE_ADMIN, pour ne pas bloquer la gestion des comptes |
| UT-ST-09 | Modifié | 03/12/2026 | Élargi à APPROVED, REJECTED et CANCELLED → même statut, pour couvrir les 12 transitions interdites (TEST-3) |
| UT-CA-01 / 02 | Ajouté | 03/12/2026 | Annulation d'une demande (API-7) : processor testé avec le vrai service de transition |
| UT-AT-01 à 03 | Ajouté | 03/12/2026 | Gestion des types par les RH (API-1) : format du code (BR-71) et libellé fait d'espaces |
| UT-AF-01 | Ajouté | 03/12/2026 | Format problem+json des 401 (SEC-2) |
| UT-AR-11 / 12, FT-09 | Abandonné | 03/12/2026 | Modification d'une demande non développée (BR-20 à 22) : on annule puis on redépose |
| FT-13 | Modifié | 03/12/2026 | Choix de l'équipe : 403 pour une ressource hors périmètre (BR-102) |
| UT-LA-01 à 04, FT-42 / 43 | Ajouté | 03/12/2026 | Décision d'équipe : les soldes sont attribués automatiquement (BR-87, AS-12) ; les RH ne font plus que les corriger (BR-86) |
| UT-LA-04 | Modifié | 03/12/2026 | Le filtre des types décomptés se fait dans la requête au repository : le test vérifie les critères de la requête |
| UT-LA-05, UT-CA-03 | Ajouté | 03/12/2026 | Type décompté sans droit annuel (AS-12) ; recrédit à l'annulation d'une demande validée (BR-84) |
| FT-44 à 46 | Ajouté | 03/12/2026 | Cycle complet demande → validation → annulation (critère d'acceptation d'API-9), correction RH et visibilité des soldes |

### Conclusion

*À rédiger : niveau de confiance dans le code livré, règles les moins bien couvertes, améliorations possibles.*

---

## 8. Historique des mises à jour

| Date | PR | Modification |
|---|---|---|
| 01/12/2026 | — | Création du plan : 88 tests unitaires, 33 tests fonctionnels, 4 vérifications de revue de code |
| 02/12/2026 | SEC-1 | UT-US-03 / 04 : contrôle déplacé dans checkPostAuth() (pas d'énumération de comptes) ; ajout d'UT-US-05 et UT-US-06 |
| 02/12/2026 | API-0 | Ajout d'UT-ME-01 / 02 (MeProvider) et de FT-34 / 35 (GET /api/me) ; synthèse mise à jour (UT-US-05 / 06 en OK) |
| 02/12/2026 | SEC-5 | UT-PW-01 à 04 et UT-MG-01 à 08 en OK ; FT-03 et FT-18 à 21 vérifiés ; ajout de FT-36 à 41 et de l'hypothèse AS-11 |
| 03/12/2026 | TEST-3 | UT-ST-01 à 09 et UT-DE-01 à 07 en OK ; UT-ST-09 élargi aux 4 statuts ; UT-DE-08 en attente des soldes (API-9) |
| 03/12/2026 | API-1 à 8, SEC-2 à 4, DOC-2 | UT-WD, UT-AR, UT-VO et UT-AB-01 en OK ; ajout d'UT-CA, UT-AT et UT-AF ; 21 FT en OK par la collection Bruno, FT-28 et FT-29 vérifiés à la main ; RV-01 à 04 en OK ; UT-AR-11 / 12 et FT-09 non réalisés ; statut « Non réalisé » ajouté |
| 03/12/2026 | API-9 | Attribution automatique des soldes : BR-86 modifiée, ajout de BR-87 et AS-12 ; ajout d'UT-LA-01 à 04 et de FT-42 / 43 |
| 03/12/2026 | API-9 / TEST-5 | UT-LB-01 à 08, UT-DE-08, UT-LA-01 à 04, FT-30, FT-42 et FT-43 en OK ; UT-LA-04 modifié ; ajout d'UT-LA-05, UT-CA-03 et FT-44 à 46 (cycle complet vérifié avec curl) |
