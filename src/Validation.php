<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Validation
{
    public static function verifier(array $demande, string $jour, PDO $db): array
    {
        // R1 : vraies dates, arrivée pas dans le passé, départ strictement après
        $dArrivee = Dates::lire((string) $demande['arrivee']);
        $dDepart = Dates::lire((string) $demande['depart']);
        $dJour = Dates::lire($jour);

        if ($dJour === null) {
            return ['La date du jour (simulation) est invalide.'];
        }
        if ($dArrivee === null || $dDepart === null) {
            return ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }

        $erreurs = [];

        if ($dArrivee < $dJour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($dDepart <= $dArrivee) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        }

        // R4 : 30 nuits au plus, au moins un adulte
        $nuits = Dates::ecartJours((string) $demande['arrivee'], (string) $demande['depart']);
        if ($nuits > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits (' . $nuits . ' nuits).';
        }
        if ((int) $demande['adultes'] < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }

        // R3 : capacité, 2 enfants = 1 place, arrondi supérieur
        $id = (int) $demande['id_bungalow'];
        $adultes = (int) $demande['adultes'];
        $enfants = (int) $demande['enfants'];

        $stmt = $db->prepare('SELECT capacite FROM bungalow WHERE id = ?');
        $stmt->execute([$id]);
        $capacite = $stmt->fetchColumn();

        if ($capacite === false) {
            $erreurs[] = "Ce numéro de bungalow n'existe pas.";
        } elseif ($enfants < 0) {
            $erreurs[] = "Le nombre d'enfants ne peut pas être négatif.";
        } else {
            $places = $adultes + intdiv($enfants + 1, 2);
            if ($places > (int) $capacite) {
                $erreurs[] = 'Capacité dépassée : ' . $places . ' places pour ' . (int) $capacite . '.';
            }
        }

        return $erreurs;
    }

    // R7 : contrôlé seulement si la demande est déjà valide 
    public static function verifierSejourMinimal(array $demande): array
    {
        $arrivee = (string) $demande['arrivee'];
        $depart = (string) $demande['depart'];
        $minimum = Tarif::nuitsMinimales($arrivee, $depart);
        $nuits = count(Dates::nuits($arrivee, $depart));

        if ($nuits < $minimum) {
            return ['Séjour trop court : ' . $minimum . ' nuits minimum pour cette période (' . $nuits . ' demandées).'];
        }

        return [];
    }
}