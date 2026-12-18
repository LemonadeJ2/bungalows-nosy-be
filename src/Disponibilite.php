<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{

    public static function estLibre(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): array {
        $sql = 'SELECT (
            SELECT COUNT(*)
            FROM reservation
            WHERE id_bungalow = :id_bungalow_r
              AND statut = \'CONFIRMEE\'
              AND arrivee < :depart_r
              AND :arrivee_r < depart
              AND (:ignorer_null = 1 OR id <> :ignorer_id)
        ) + (
            SELECT COUNT(*)
            FROM fermeture
            WHERE id_bungalow = :id_bungalow_f
              AND debut < :depart_f
              AND :arrivee_f < fin
        ) AS conflits';

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':id_bungalow_r', $idBungalow, PDO::PARAM_INT);
        $stmt->bindValue(':depart_r', $depart, PDO::PARAM_STR);
        $stmt->bindValue(':arrivee_r', $arrivee, PDO::PARAM_STR);
        $stmt->bindValue(':ignorer_null', $ignorerReservationId === null ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':ignorer_id', $ignorerReservationId ?? 0, PDO::PARAM_INT);
        $stmt->bindValue(':id_bungalow_f', $idBungalow, PDO::PARAM_INT);
        $stmt->bindValue(':depart_f', $depart, PDO::PARAM_STR);
        $stmt->bindValue(':arrivee_f', $arrivee, PDO::PARAM_STR);
        $stmt->execute();

        $conflits = (int) $stmt->fetchColumn();

        if ($conflits > 0) {
            return ['Le bungalow n\'est pas disponible sur cette période (occupé ou fermé).'];
        }

        return [];
    }

    // Bonus A
    public static function prochaineArriveeLibre(
        PDO $db,
        int $idBungalow,
        string $debutRecherche,
        int $nuits
    ): ?string {
        if (Dates::lire($debutRecherche) === null || $nuits <= 0) {
            return null;
        }

        for ($i = 0; $i < 365; $i++) {
            $arrivee = Dates::ajouter($debutRecherche, $i);
            $depart = Dates::ajouter($arrivee, $nuits);

            if (self::estLibre($db, $idBungalow, $arrivee, $depart) === []) {
                return $arrivee;
            }
        }

        return null;
    }
}