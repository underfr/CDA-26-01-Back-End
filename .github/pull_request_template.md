## Issue

<!-- Les PR vont dans dev : « Closes #12 » ne ferme pas l'issue, la fermer à la main après le merge. -->
Issue : #

## Ce qui change

-

## Comment vérifier

<!-- Commandes, requêtes Bruno, pages du front à ouvrir… -->

## Definition of Done

- [ ] La branche part de `dev` et s'appelle `feature/<nom>` ou `fix/<nom>`
- [ ] Les commits suivent Conventional Commits (`feat:`, `fix:`, `docs:`, `test:`…)
- [ ] `php bin/phpunit` passe en local et la CI est verte
- [ ] Le nouveau code est testé ; les règles appliquées sont citées par leur identifiant (BR-xx) dans le code
- [ ] `docs/test-plan.md` est à jour (cas ajoutés, statuts)
- [ ] Si un endpoint change : `docs/openapi.json` est réexporté et la collection Bruno est à jour
- [ ] Si le schéma change : la migration est incluse
- [ ] Aucun secret, aucune clé JWT, pas de `.env.local`
- [ ] Relue et approuvée par un autre membre de l'équipe
