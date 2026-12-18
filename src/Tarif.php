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

    // R6 : à compléter
    public static function coefficientWeekEnd(string $nuit): int
    {
        return 100;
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
    
    public static function remiseDuree(int $nbNuits, int $sousTotal): array
    {
        $pourcentage = 0;
        if ($nbNuits >= self::REMISE_DUREE_SEUIL_2) {
            $pourcentage = self::REMISE_DUREE_TAUX_2;
        } elseif ($nbNuits >= self::REMISE_DUREE_SEUIL_1) {
            $pourcentage = self::REMISE_DUREE_TAUX_1;
        }

        return [
            'type' => 'longue durée',
            'pourcentage' => $pourcentage,
            'montant' => self::montantRemise($sousTotal, $pourcentage),
        ];
    }

    public static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }

}