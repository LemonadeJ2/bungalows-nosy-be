# Notes du binôme

**Binôme :** Rovatiana RAJAONARIMANANA (A) et Jeremie RAZAFINDRATSIRA (B)
**Groupe / classe :** Groupe B / S5

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande | Disponibilité |
| 2 | Saisons, week-end, jour minimal | Remises, taxe, accompte |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |
| 4 | Bonus A | Test + Capture |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

| Classe | Rôle |
|---|---|
| `Bungalows\Base` | Connexion SQLite fournie (`ouvrir()`, `enMemoire()`) |
| `Bungalows\Dates` | Lecture des dates, écart en jours, liste des nuits (fourni) |
| `Bungalows\Validation` | R1, R3, R4 : liste des refus d'une demande (Personne A) |
| `Bungalows\Disponibilite` | R2 : requête SQL de comptage des conflits; renvoie la liste des refus (Personne B) |
| `Bungalows\Tarif` | R5/R6 : coefficient saison × week-end, `prixNuit()` et `sousTotal()` utilisés par B |


## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-02-30` (30 février) | Refus immédiat, un seul message : `Dates::lire()` échoue | `curl -X POST /devis` avec cette date |
| 2 | R3 | Ylang, 2 adultes + 1 enfant | Refus : `2 + intdiv(1+1, 2) = 3 > 2` places | Jeu d'essai Ylang 2/1 |
| 3 | R3 | Vanille, 2 adultes + 5 enfants | Refus : `2 + 3 = 5 > 4` places | Jeu d'essai Vanille 2/5 |
| 4 | R4 | Ylang, 10/02 → 13/03/2027 | Refus : 31 nuits > 30 (`Dates::ecartJours`) | `curl` avec ces dates |
| 5 | R4 | Vanille, 0 adulte + 1 enfant | Refus « au moins un adulte », sans refus capacité | Jeu d'essai 0/1 |
| 6 | R2 | Ylang, 14 → 16 janvier 2027 | Refus indisponible : une nuit commune avec Rasoa | Jeu d'essai du §3 |
| 7 | R6 | Vanille, nuit du vendredi 05/02/2027 (basse) | 180 000 × 100 % × 120 % = 216 000 Ar | Jeu d'essai A du §4 |
| 8 | R6 | Vanille, nuit du vendredi 16/07/2027 (haute) | 180 000 × 150 % × 120 % = 324 000 Ar | Jeu d'essai du §4 |
| 9 | R7 | Vanille 24 → 27/12/2027 (3 nuits) | Refus : une nuit tombe le 24/12 → 5 nuits minimum | Jeu d'essai du §4 |
| 10 | R7 | Vanille 14 → 16/07/2027 (2 nuits) | Refus : la nuit du 15 est en haute saison → 3 nuits minimum | Jeu d'essai du §4 |
| 11 | R7 | Vanille 20 → 23/12/2027 (3 nuits) | Accepté : 20-22 décembre en basse saison → 1 nuit minimum | Jeu d'essai du §4 |
| 12 | R14 | Arrivée 15/08/2027 annulée le 28/07 (13 jours) | Haute saison : seuil doublé → 70 %, pénalité 1 020 600 Ar | Jeu d'essai du §5 |
| 13 | R14 | Arrivée 10/02/2027 annulée le 28/01 (13 jours) | Basse saison → 30 %, pénalité 136 800 Ar | Jeu d'essai Rakoto |
| 14 | Bonus A | Ylang 10 → 13/01/2027 (3 nuits, occupé) | Renvoie 2027-01-16 : le 14 est libre mais 14→17 chevauche Rasoa (jusqu'au 16) ; le 16 est un jour de départ autorisé | curl du jeu d'essai Bonus A |
| 15 | Bonus A | Vanille 01 → 04/03/2027 (fermeture toiture) | Renvoie 2027-03-08, date de fin de fermeture | curl du jeu d'essai Bonus A |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus en haute saison) | 0 % du net | 0 % du net |
| 7 à 13 (14 à 27) | 30 % du net | 30 % du net |
| 2 à 6 (4 à 13) | 70 % du net | 70 % du net |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % du net | 100 % du net |

## Réponses aux questions

1. arrivee1 < depart2 AND depart1 > arrivee2
2. Le jour du départ, le bungalow est libéré le matin et la nuit a déjà été payée par le premier client : un autre client peut arriver ce même jour sans nuit commune. Exemple réel : Rakoto part d'Ylang le 14/01/2027 et Rasoa y arrive le 14/01/2027 — accepté.
3. Non applicable signifie qu'il n'est pas possible d'appliquer une remise sur le jour choisit, tant dis que non cummulable signifie qu'on ne peut appliquer qu'une seule remise meme si en théorie on peut etre éligible à d'autre
4. la taxe de séjour est de 2 000 Ar par adulte et par nuit, comptée sur les 7 premières nuits seulement
5. Une arrivée le 15/07/2027 est en haute saison : R14 double les seuils, donc 13 jours avant tombent dans la tranche 4-13 → 70 %. Une arrivée le 14/07 est en saison moyenne : les seuils normaux s'appliquent, 13 jours tombent dans 7-13 → 30 %. Seule la nuit d'arrivée est examinée.
6. Supprimer la ligne avec `DELETE` ferait disparaître la trace de l'annulation alors que la gérante veut seulement libérer le bungalow. Deux informations perdues : (1) les montants `penalite` et `remboursement` calculés selon R13/R14, nécessaires pour la comptabilité et pour expliquer le montant au client ; (2) la date `annulee_le` et le statut `ANNULEE`, qui prouvent que le séjour a été annulé et permettent à R9 de ne pas le compter comme séjour terminé. La suppression logique libère bien le bungalow puisque `Disponibilite` ne compte que les réservations `CONFIRMEE`, tout en gardant l'historique.


## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
