# Journal d'usage de l'IA individuel

**Nom et prénom :** RAJAONARIMANANA Rovatiana
**Numéro étudiant :** ETU4153
**Binôme avec :** RAZAFINDRATSIRA Jérémie (ETU4286)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | 12h09 | ChatGPT | Correction de syntaxe | Gardée | | Pas d'erreur de compilation | `27a90d5` |
| 1 | 12h12 | ChatGPT | Création de `test-r1.php` pour tester si R1 est validée | Gardée | | 30 février : REFUS — Les dates doivent être de vraies dates au format AAAA-MM-JJ. / départ = arrivée : REFUS — Le départ doit être strictement après l'arrivée./  arrivée passée: REFUS — L'arrivée ne peut pas être dans le passé. / arrivée aujourd hui: ACCEPTÉ / séjour normal: ACCEPTÉ | `27a90d5` |
| 2 | 12h20 | ChatGPT | Création de `test-r3.php` pour tester si R3 est validée | Modifiée | Ajout du refus « bungalow inexistant » et de `enfants < 0`, non demandés littéralement par R3 mais nécessaires dès qu'on interroge la table dans `Validation.php` | Ylang 2/1 refus, Vanille 2/4 accepté, 2/5 refus, id 99 refus, 30/02 = refus date seul | `312b943` |
| 3 | 13h00 | ChatGPT | Générer les commandes `curl` pour les jeux d'essais en Niveau 1 | Gardée | | Jeu d'essai | `3f2c5a3` |
| 4 | 13h50 | ChatGPT | Corriger les erreurs de syntaxe et vérifier si mes formules correspondent aux exigences + commande de test | Gardée | | `curl` : 04/02 → 180 000, 16/07 → 270 000, 14→16/09 → 216 000 puis 270 000 | `42f4641` |
| 5 | 14h10 | ChatGPT | Savoir si il existe un moyen d'assigner des lettres pour chaque jour de la semaine au lieu de faire un `ìf` | Gardée | | Résultats accurate lors des tests | `94f046a` |
| 6 | 14h50 | ChatGPT | Requête SQL pour tester R2 + R7 | Gardée | | Vérification résultat dans navigateur | `6f8f879` |
| 7 | 15h30 | ChatGPT | Générer le contenu de la route d'annulation dans `index.php` | Gardée | |  7 curl du jeu d'essai Rakoto, base recréée à chaque fois | `af50dec` |
| 8 | 17h20 | ChatGPT | Quoi ajouter pour remplir les demandes de Bonus A | Modifiée | J'ai placé la recherche dans `Disponibilite` et affiché le résultat même en cas de refus, en protégeant `Dates::ecartJours()` avec `Dates::lire()` | 2 curl + test fermeture d'un an | `460c1a3` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R1, R3, R4, R6, R7

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
