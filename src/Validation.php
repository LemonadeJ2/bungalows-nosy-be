<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Validation
{
    public static function verifier(array $demande, string $jour, PDO $db): array
    {
        // R1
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


        // R3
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
}