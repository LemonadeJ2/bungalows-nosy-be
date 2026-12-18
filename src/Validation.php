<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Validation
{
    public static function verifier(array $demande, string $jour, PDO $db): array
    {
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

        return $erreurs;
    }
}