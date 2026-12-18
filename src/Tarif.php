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

    // R9 (remise de fidélité)
    private const REMISE_FIDELITE_SEUIL_1 = 2;
    private const REMISE_FIDELITE_TAUX_1 = 5;
    private const REMISE_FIDELITE_SEUIL_2 = 5;
    private const REMISE_FIDELITE_TAUX_2 = 8;

    // R11 (taxe de séjour)
    private const TAXE_PAR_ADULTE_PAR_NUIT = 2000;
    private const TAXE_NUITS_MAX = 7;

    // R12
    private const ACOMPTE_TAUX = 30;
    private const ACOMPTE_MILLIER = 1000;
    private const ACOMPTE_SEUIL_JOURS = 7;

    // =========================================================
    // Dev A (R5, R6, R7) : prix des nuits / sous-total
    // =========================================================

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

    // R9
    public static function nbSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $stmt = $db->prepare(
            "SELECT COUNT(*)
             FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND LOWER(TRIM(email)) = LOWER(TRIM(:email))"
        );
        $stmt->bindValue(':jour', $jour, PDO::PARAM_STR);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public static function contientHauteSaison(array $nuits): bool
    {
        foreach ($nuits as $nuit) {
            if (self::estHauteSaison($nuit)) {
                return true;
            }
        }
        return false;
    }

    public static function remiseFidelite(int $nbSejoursTermines, bool $contientHauteSaison, int $sousTotal): array
    {
        $pourcentage = 0;

        // R9 : non applicable si au moins une nuit du séjour est en haute saison
        if (!$contientHauteSaison) {
            if ($nbSejoursTermines >= self::REMISE_FIDELITE_SEUIL_2) {
                $pourcentage = self::REMISE_FIDELITE_TAUX_2;
            } elseif ($nbSejoursTermines >= self::REMISE_FIDELITE_SEUIL_1) {
                $pourcentage = self::REMISE_FIDELITE_TAUX_1;
            }
        }

        return [
            'type' => 'fidélité',
            'pourcentage' => $pourcentage,
            'montant' => self::montantRemise($sousTotal, $pourcentage),
        ];
    }

    // R10
    public static function choisirRemise(array $remiseDuree, array $remiseFidelite): array
    {
        // La plus forte ; en cas d'égalité, la remise de longue durée est retenue.
        if ($remiseFidelite['pourcentage'] > $remiseDuree['pourcentage']) {
            return $remiseFidelite;
        }

        return $remiseDuree;
    }

    // R11
    public static function taxeSejour(int $nbAdultes, int $nbNuits): int
    {
        $nuitsTaxees = min($nbNuits, self::TAXE_NUITS_MAX);
        return self::TAXE_PAR_ADULTE_PAR_NUIT * $nbAdultes * $nuitsTaxees;
    }

    //R12
    public static function acompte(int $net, string $arrivee, string $jour): int
    {
        $joursAvantArrivee = Dates::ecartJours($jour, $arrivee);
        if ($joursAvantArrivee < self::ACOMPTE_SEUIL_JOURS) {
            return $net;
        }

        $montant = intdiv($net * self::ACOMPTE_TAUX, 100);
        $montant = intdiv($montant + self::ACOMPTE_MILLIER - 1, self::ACOMPTE_MILLIER) * self::ACOMPTE_MILLIER;

        if ($montant > $net) {
            $montant = $net;
        }

        return $montant;
    }

    // R8 (remise de longue durée) — restaurée après le rebase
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

    /** R10 : remise en ariary, arrondie à l'ariary le plus proche (0,5 vers le haut). */
    public static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}