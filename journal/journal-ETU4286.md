# Journal de bord individuel

**Nom et prénom :** RAZAFINDRATSIRA Jeremie
**Numéro étudiant :** ETU4286
**Binôme avec :** RAJAONARIMANANA Rovatiana (ETU4153)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 12:04 | 1 | Disponibilité d'un bungalow | `f2c3254` | Ylang (refus)  | le refus des nuits en commun n'est pas encore pris en charge|
| 2 | 12:30 | 1 | Controle de disponibilité du bungalow | `a195bb8` | Ylang	12 → 16 janvier 2027 | |
| 3 | 12:50 | 1 | Création Route Post pour le test dans le navigateur | `e357413` | Ylang 2/0 14/01/27 -> 16/01/27 | le post n'est pas totalement fonctionnel |
| 4 | 18/12 14:11 | 2 | Remise de longue durée (R8) | `904fcd3` | 7 nuits / sous-total 1 332 000 -> 10 % = 133 200 ; 14 nuits / 3 700 000 -> 15 % = 555 000 ; 3 nuits -> 0 % | Seuils/taux mis en constantes |
| 5 | 18/12 14:27 | 2 | Remise fidélité et contrôle haute saison (R9, R10) | `c41e936` | Rakoto (2 séjours terminés) -> 5 % ; Faly (5) -> 8 % ; séjour avec nuit haute saison (13-18/07/2027) -> fidélité non applicable ; égalité -> longue durée retenue | Comptage en base (email normalisé, CONFIRMEE, depart <= jour) |
| 6 | 18/12 14:31 | 2 | Affichage des remises dans le devis (R8-R10) | `e0918d5` | Vanille 08-15/02/2027 inconnu -> remise longue durée 10 % (133 200), net 1 198 800 ; faly même période -> durée 10 % retenue (R10) | R11/R12 (taxe, acompte) encore à faire |
| 7 | 18/12 15:05 | 2 | Ajout de la taxe de séjour (R11) | `3ceba8b` | 2 adultes x 3 nuits = 12 000 Ar ; 3 adultes x 5 nuits (cas D) = 30 000 Ar ; 2 adultes x 14 nuits plafonné à 7 (cas F) = 28 000 Ar | Taxe calculée sur les 7 premières nuits, enfants exonérés, non remisée ; R12 (acompte) reste à faire |
| 8 | 18/12 15:05 | 2 | Ajout du calcul de l'acompte (R12) | `246d951` | Cas A net 612 000 -> acompte 184 000 ; cas F net 3 145 000 -> 944 000 ; cas G (arrivée dans moins de 7 jours, 2027-02-26 pour 2027-03-01) -> net entier 2 340 000 | 30 % du net arrondi au millier supérieur, plafonné au net ; si arrivée < 7 jours net entier exigé |
| 9 | 18/12 15:46 | 3 | Réservation sûre avec remise fidélité (R9, R15) | `1f0f084` | Réservation D2 (Vanille 2027-02-08->2027-02-13, rakoto@exemple.mg, 2 adultes, jour 2026-12-18) : net 889 200, taxe 20 000, verse 267 000 ; 2e réservation du même créneau refusée (occupé) | `POST /reserver` revalide R1/R3/R4/R7/R2, recalcule le devis (R9 fidélité côté serveur) puis vérif dispo + INSERT dans la même transaction BEGIN IMMEDIATE, COMMIT/ROLLBACK garanti |
| 10 | 18/12 15:53 | 3 | Preuve de concurrence réservation (R15) | `969ed1d` | `php concurrence.php` : sans verrou 2 insertions passent (double réservation) ; avec méthode protégée le 2e est bloqué (`database is locked`) puis refusé après COMMIT, total final = 1 | |
| 11 | 18/12 16:24 | 3 | Captures d'écran des écrans à livrer | `2a7ba87` | Refus : Ylang 2027-01-14->2027-01-16 (occupé) ; Devis : Vanille 2027-02-08->2027-02-13 rakoto@exemple.mg (fidélité 5 %, net 889 200 Ar, acompte 267 000 Ar) ; Réservation : même séjour enregistré (CONFIRMEE) ; Annulation : Rakoto Ylang 2027-01-10->2027-01-14 annulée le 2027-01-03 (pénalité 30 %, 136 800 Ar, remb. 200 Ar) | 4 captures demandées par le livrable : refus, devis, réservation, annulation |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `27a90d5` / `312b943` | R1 et R3 étaient bien dans `Validation.php` mais la route `POST /devis` ne les appelait pas : branchement corrigé | `3f2c5a3` |
| 2 | `42f4641` / `6f8f879` | `Tarif::prixNuit()` fait un seul arrondi (saison × week-end) et R7 est bien cumulable avec R2 via `array_merge` | `fd29e4f` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 800ecea |
| 2 | `niveau-2` | 38b1e52 |
| 3 | `niveau-3` | d93270b |
| 4 | `bonusA`   | b5b651e |
