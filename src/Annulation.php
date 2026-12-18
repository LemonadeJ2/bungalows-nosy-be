<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    private const SEUILS = [
        ['depuis' => 14, 'pourcentage' => 0],
        ['depuis' => 7, 'pourcentage' => 30],
        ['depuis' => 2, 'pourcentage' => 70],
        ['depuis' => 0, 'pourcentage' => 100],
    ];

    public static function joursAvantArrivee(string $jour, string $arrivee): int
    {
        return Dates::ecartJours($jour, $arrivee);
    }

    // R13 + R14 : seuils doublés si la nuit d'arrivée est en haute saison
    public static function pourcentagePenalite(int $joursAvant, bool $hauteSaison = false): int
    {
        $facteur = $hauteSaison ? 2 : 1;

        foreach (self::SEUILS as $palier) {
            if ($joursAvant >= $palier['depuis'] * $facteur) {
                return $palier['pourcentage'];
            }
        }

        return 100;
    }

    public static function penalite(int $net, int $pourcentage): int
    {
        return intdiv($net * $pourcentage + 50, 100);
    }

    public static function remboursement(int $verse, int $penalite): int
    {
        return max(0, $verse - $penalite);
    }

    public static function resteDu(int $verse, int $penalite): int
    {
        return max(0, $penalite - $verse);
    }
}