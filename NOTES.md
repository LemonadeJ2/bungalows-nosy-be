# Notes du binôme

**Binôme :** Rovatiana RAJAONARIMANANA(A) et Jeremie RAZAFINDRATSIRA (B)
**Groupe / classe :** Groupe B / S5

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande | Disponibilité |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

| Classe | Rôle |
|---|---|
| `Bungalows\Base` | Connexion SQLite fournie (`ouvrir()`, `enMemoire()`) |
| `Bungalows\Dates` | Lecture des dates, écart en jours, liste des nuits (fourni) |
| `Bungalows\Validation` | R1, R3, R4 : liste des refus d'une demande (Personne A) |
| `Bungalows\Disponibilite` | R2 : requête SQL de comptage des conflits (Personne B) |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. arrivee1 < depart2 AND depart1 > arrivee2
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
