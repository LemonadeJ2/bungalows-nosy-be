<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

final class Reservation
{
    public static function calculerDevis(PDO $db, array $saisie, string $jour): array
    {
        $nuits = Dates::nuits((string) $saisie['arrivee'], (string) $saisie['depart']);
        $nbNuits = count($nuits);

        $detail = Tarif::detailNuits($db, (int) $saisie['id_bungalow'], (string) $saisie['arrivee'], (string) $saisie['depart']);
        $sousTotal = Tarif::sousTotal($db, (int) $saisie['id_bungalow'], (string) $saisie['arrivee'], (string) $saisie['depart']);

        $remiseDuree = Tarif::remiseDuree($nbNuits, $sousTotal);
        $nbSejoursTermines = Tarif::nbSejoursTermines($db, (string) $saisie['email'], $jour); // R9
        $remiseFidelite = Tarif::remiseFidelite(
            $nbSejoursTermines,
            Tarif::contientHauteSaison($nuits),
            $sousTotal
        ); // R9 : non applicable si une nuit est en haute saison
        $remise = Tarif::choisirRemise($remiseDuree, $remiseFidelite); // R10
        $net = $sousTotal - $remise['montant'];

        $taxe = Tarif::taxeSejour((int) $saisie['adultes'], $nbNuits); // R11
        $total = $net + $taxe;
        $acompte = Tarif::acompte($net, (string) $saisie['arrivee'], $jour); // R12

        return [
            'nuits' => $nuits,
            'nbNuits' => $nbNuits,
            'detail' => $detail,
            'sousTotal' => $sousTotal,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }

    public static function reserver(PDO $db, array $saisie, string $jour): array
    {
        // R1, R3, R4 (revalidation serveur)
        $erreurs = Validation::verifier($saisie, $jour, $db);
        if ($erreurs !== []) {
            return ['ok' => false, 'message' => 'Réservation refusée.', 'erreurs' => $erreurs];
        }

        // R7 : contrôlé seulement si la demande est valide (§2.4), peut se cumuler avec R2
        $erreursR7 = Validation::verifierSejourMinimal($saisie);

        $db->exec('BEGIN IMMEDIATE'); // R15 : verrouillage dès le début
        try {
            // R2 : disponibilité vérifiée dans la même transaction que l'insertion
            $erreursR2 = Disponibilite::estLibre(
                $db,
                (int) $saisie['id_bungalow'],
                (string) $saisie['arrivee'],
                (string) $saisie['depart']
            );

            $erreurs = array_merge($erreursR7, $erreursR2);
            if ($erreurs !== []) {
                $db->exec('ROLLBACK');
                return ['ok' => false, 'message' => 'Réservation refusée.', 'erreurs' => $erreurs];
            }

            // Recalcul complet côté serveur (R5-R12, dont R9 fidélité)
            $devis = self::calculerDevis($db, $saisie, $jour);

            $stmt = $db->prepare(
                'INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, \'CONFIRMEE\', :net, :taxe, :verse, :cree_le)'
            );
            $stmt->execute([
                ':id_bungalow' => (int) $saisie['id_bungalow'],
                ':nom_client' => (string) $saisie['nom_client'],
                ':email' => trim((string) $saisie['email']),
                ':arrivee' => (string) $saisie['arrivee'],
                ':depart' => (string) $saisie['depart'],
                ':adultes' => (int) $saisie['adultes'],
                ':enfants' => (int) $saisie['enfants'],
                ':net' => $devis['net'],
                ':taxe' => $devis['taxe'],
                ':verse' => $devis['acompte'], // acompte considéré comme versé
                ':cree_le' => $jour,
            ]);

            $db->exec('COMMIT');
            return [
                'ok' => true,
                'message' => 'Réservation enregistrée. Acompte versé : ' . number_format($devis['acompte'], 0, ',', ' ') . ' Ar.',
                'erreurs' => [],
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->exec('ROLLBACK');
            }
            throw $e;
        }
    }
}
