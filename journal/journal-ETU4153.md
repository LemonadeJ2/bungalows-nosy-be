# Journal de bord individuel

**Nom et prénom :** RAJAONARIMANANA Rovatiana
**Numéro étudiant :** ETU4153
**Binôme avec :** RAZAFINDRATSIRA Jérémie (ETU4286)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | 18/12 12h16 | 1 | Ajout du contrôle des dates (R1) | `27a90d5` | 30 février : REFUS — Les dates doivent être de vraies dates au format AAAA-MM-JJ. / départ = arrivée : REFUS — Le départ doit être strictement après l'arrivée./  arrivée passée: REFUS — L'arrivée ne peut pas être dans le passé. / arrivée aujourd hui: ACCEPTÉ / séjour normal: ACCEPTÉ |  |
| 1 | 18/12 12h30 | 1 | Ajout du contrôle de capacité (R3) | `312b943` | Ylang 2/1 refus, Vanille 2/4 accepté, 2/5 refus, id 99 refus, 30/02 = refus date seul | `intdiv(enfants+1, 2)` |
| 2 | 18/12 13h00 | 1 | Ajout des contrôles de durée et d'adulte (R4) + branchement de Validation dans POST /devis | `3f2c5a3` | Ylang 10/02→13/03 : refus 31 nuits ; Vanille 0/1 : refus adulte seul ; Ylang 0/8 : adulte + capacité ; 30/02 : refus date seul | Encodage Disponibilite corrigé, retour `array` confirmé |
| 3 | 18/12 13h50 | 2 | Ajout des saisons (R5) et du détail nuit par nuit | `42f4641` | Vanille 04/02 → 180 000 (basse), 16/07 → 270 000 (haute), 15/09 → 270 000, 16/09 → 216 000, 15/12 → 270 000, 05/01 → 270 000 | `coefficientWeekEnd()` laissé à 100 ; B utilise `Tarif::prixNuit()` |
| 4 | 18/12 14h25 | 2 | Majoration week-end (R6) | `94f046a` | Vanille 04→07/02 : 180 000 + 216 000 + 216 000 = 612 000 ; 16/07 : 324 000 ; Baobab 01→15/03 : 3 700 000 | Un seul arrondi dans `prixNuit()`, pas de double arrondi saison puis week-end | 
| 5 | 18/12 14h50 | 2 | Séjour minimal (R7) et cumul R7+R2 | `6f8f879` | Vanille 24→27/12 : refus 5 nuits ; 14→16/07 : refus 3 nuits ; 20→23/12 : accepté ; Ylang test 24→26/12 : 2 refus ensemble | `Tarif::nuitsMinimales()` réutilise `estHauteSaison()` ; aucun `date()` caché |
| 6 | 18/12 15h30 | 3 | Pénalité d'annulation (R13) | `af50dec` | Rakoto n°3 : 27/12 → 0 / 137 000 / 0 ; 03/01 → 136 800 / 200 / 0 ; 05/01 → 319 200 / 0 / 182 200 ; 12/01 → 456 000 / 0 / 319 000 ; refus départ et doublon | Suppression logique (UPDATE), `reste dû` affiché dans le message |
| 7 | 18/12 16h48 | 3 | Doubling des seuils en haute saison (R14) | `44e7484` | Vanille 10→15/08 : 13/07 → 0 / 438 000 / 0 ; 28/07 → 1 020 600 / 0 / 582 600 ; 06/08 idem ; 07/08 → 1 458 000 / 0 / 1 020 000 ; Rakoto 28/12 → 30 % | Seule la nuit d'arrivée est testée via `Tarif::estHauteSaison()` |
| 8 | 18/12 17h20 | Bonus | Prochaine arrivée libre (Bonus A) | `460c1a3` | Ylang 10→13/01 : refus + 2027-01-16 ; Vanille 01→04/03 : 2027-03-08 ; Baobab fermé un an : aucune dans un an | `estLibre()` réutilisé sur 365 dates ; `max(arrivee, jour)` évite une date passée |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `e357413` | Message avec accents cassés et `estLibre(): array` au lieu de `bool` ; corrigé localement, NOTES.md mis à jour | `3f2c5a3` |
| 2 | `904fcd3` (rebase `fee78bd`) | `remiseDuree()` et `montantRemise()` perdus au rebase sur R7, alors que `index.php` les appelait encore | `38b1e52` |
| 3 | `1f0f084` / `969ed1d` | `Reservation::reserver()` prend bien `BEGIN IMMEDIATE` avant `estLibre()` et l'INSERT, avec `COMMIT`/`ROLLBACK` garantis par le `try/catch` ; la fusion `d93270b` a restauré la fermeture manquante de la route `POST /reserver` (sinon `/annuler` était absorbée) | `d93270b` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `800ecea` |
| 2 | `niveau-2` | `38b1e52` |
| 3 | `niveau-3` | `d93270b` |
| 4 | `bonusA` | `b5b651e` |
