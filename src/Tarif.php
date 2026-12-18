<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Tarif
{   
    private const REMISE_DUREE_SEUIL_1 = 7;
    private const REMISE_DUREE_TAUX_1 = 10;
    private const REMISE_DUREE_SEUIL_2 = 14;
    private const REMISE_DUREE_TAUX_2 = 15;
    // R5
    public static function coefficientSaison(string $nuit): int
    {
        $md = substr($nuit, 5);

        // Haute : 15/07 → 15/09 et 15/12 → 05/01 (bornes incluses, chevauchement d'année)
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return 150;
        }

        // Moyenne : 01/05 → 14/07 et 16/09 → 30/11
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return 120;
        }

        // Basse : 06/01 → 30/04 et 01/12 → 14/12
        return 100;
    }

    public static function estHauteSaison(string $nuit): bool
    {
        return self::coefficientSaison($nuit) === 150;
    }

    // R6
    public static function coefficientWeekEnd(string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            return 100;
        }
        $numeroJour = (int) $date->format('N');
        return ($numeroJour === 5 || $numeroJour === 6) ? 120 : 100;
    }

    // Formule R6 : base × saison% × week-end% / 10 000
    public static function prixNuit(string $nuit, int $prixBase): int
    {
        $coef = self::coefficientSaison($nuit) * self::coefficientWeekEnd($nuit);
        return intdiv($prixBase * $coef + 5000, 10000);
    }

    public static function detailNuits(PDO $db, int $idBungalow, string $arrivee, string $depart): array
    {
        $stmt = $db->prepare('SELECT prix_base FROM bungalow WHERE id = ?');
        $stmt->execute([$idBungalow]);
        $prixBase = (int) $stmt->fetchColumn();

        $detail = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $detail[] = [$nuit, self::prixNuit($nuit, $prixBase)];
        }
        return $detail;
    }

    // Sous-total : somme des prix des nuits (avant remises/taxe)
    public static function sousTotal(PDO $db, int $idBungalow, string $arrivee, string $depart): int
    {
        $total = 0;
        foreach (self::detailNuits($db, $idBungalow, $arrivee, $depart) as $ligne) {
            $total += $ligne[1];
        }
        return $total;
    }

    // R7 : 5 nuits autour du Nouvel An, sinon 3 en haute saison, sinon 1
    public static function nuitsMinimales(string $arrivee, string $depart): int
    {
        $nuits = Dates::nuits($arrivee, $depart);
        $minimum = 1;

        // 24 décembre → 1er janvier inclus 
        foreach ($nuits as $nuit) {
            $md = substr($nuit, 5); 
            if ($md >= '12-24' || $md <= '01-01') {
                return 5; 
            }
        }

        foreach ($nuits as $nuit) {
            if (self::estHauteSaison($nuit)) {
                $minimum = 3;
                break;
            }
        }

        return $minimum;
    }
}