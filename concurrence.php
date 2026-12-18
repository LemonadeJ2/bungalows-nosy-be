<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Reservation;

/**
 * Preuve R15 : concurrence sur la réservation d'un même bungalow.
 * Lance : php concurrence.php
 */
$chemin = __DIR__ . '/data/concurrence-test.sqlite';
@unlink($chemin);

$setup = new PDO('sqlite:' . $chemin);
$setup->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$setup->exec('PRAGMA foreign_keys = ON');
$setup->exec(file_get_contents(__DIR__ . '/schema.sql'));
$setup->exec(file_get_contents(__DIR__ . '/seed.sql'));
$setup = null;

function conn(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0'); // ne pas attendre : on veut voir le blocage
    return $db;
}

function compter(PDO $db, int $idBungalow, string $arrivee, string $depart): int
{
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM reservation
         WHERE id_bungalow = :id AND statut = 'CONFIRMEE'
           AND arrivee < :depart AND :arrivee < depart"
    );
    $stmt->execute([':id' => $idBungalow, ':arrivee' => $arrivee, ':depart' => $depart]);
    return (int) $stmt->fetchColumn();
}

$idBungalow = 1; // Ylang
$arrivee = '2027-04-01';
$depart = '2027-04-03';
$jour = '2026-12-18';

echo "=== (a) SANS verrou : vérif puis insertion, deux connexions ===\n";
$db1 = conn($chemin);
$db2 = conn($chemin);

// Nettoyage du créneau cible
$db1->prepare("DELETE FROM reservation WHERE id_bungalow = :id AND arrivee = :a AND depart = :d")
    ->execute([':id' => $idBungalow, ':a' => $arrivee, ':d' => $depart]);

$conflit1 = compter($db1, $idBungalow, $arrivee, $depart);
$conflit2 = compter($db2, $idBungalow, $arrivee, $depart);
echo "Connexion 1 voit $conflit1 conflit(s)\n";
echo "Connexion 2 voit $conflit2 conflit(s) (pas de verrou, elle lit aussi 0)\n";

$insert = "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
           VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, 2, 0, 'CONFIRMEE', 240000, 8000, 72000, :cree_le)";
$stmt1 = $db1->prepare($insert);
$stmt1->execute([':id_bungalow' => $idBungalow, ':nom_client' => 'Client 1', ':email' => 'c1@exemple.mg', ':arrivee' => $arrivee, ':depart' => $depart, ':cree_le' => $jour]);
$stmt2 = $db2->prepare($insert);
$stmt2->execute([':id_bungalow' => $idBungalow, ':nom_client' => 'Client 2', ':email' => 'c2@exemple.mg', ':arrivee' => $arrivee, ':depart' => $depart, ':cree_le' => $jour]);

$totalA = compter($db1, $idBungalow, $arrivee, $depart);
echo "Après deux insertions sans verrou : $totalA réservation(s) CONFIRMEE sur le même créneau => DOUBLE RÉSERVATION\n\n";

echo "=== (b) AVEC méthode protégée (BEGIN IMMEDIATE) ===\n";
// On repart d'un créneau libre
$db1->prepare("DELETE FROM reservation WHERE id_bungalow = :id AND arrivee = :a AND depart = :d")
    ->execute([':id' => $idBungalow, ':a' => $arrivee, ':d' => $depart]);

$db1 = conn($chemin);
$db2 = conn($chemin);
$saisie = [
    'id_bungalow' => $idBungalow,
    'nom_client' => 'Client 2',
    'email' => 'client2@exemple.mg',
    'arrivee' => $arrivee,
    'depart' => $depart,
    'adultes' => 2,
    'enfants' => 0,
];

// Client 1 démarre une réservation (transaction en cours, verrou d'écriture pris)
$db1->exec('BEGIN IMMEDIATE');
$conflit = compter($db1, $idBungalow, $arrivee, $depart);
echo "Client 1 : transaction BEGIN IMMEDIATE ouverte, conflits vus = $conflit (créneau libre)\n";

// Pendant que client 1 est en cours, client 2 tente la réservation protégée
try {
    $resultat = Reservation::reserver($db2, $saisie, $jour);
    echo "Client 2 (pendant la transaction du client 1) : " . ($resultat['ok'] ? 'ACCEPTÉ (problème)' : 'REFUSÉ') . "\n";
    if (!empty($resultat['erreurs'])) {
        echo "  -> " . implode(' | ', $resultat['erreurs']) . "\n";
    }
    echo "  -> message : " . $resultat['message'] . "\n";
} catch (Throwable $e) {
    echo "Client 2 (pendant la transaction du client 1) : BLOQUÉ par SQLite\n";
    echo "  -> " . $e->getMessage() . "\n";
}

// Client 1 termine sa réservation
$stmt1 = $db1->prepare($insert);
$stmt1->execute([':id_bungalow' => $idBungalow, ':nom_client' => 'Client 1', ':email' => 'c1@exemple.mg', ':arrivee' => $arrivee, ':depart' => $depart, ':cree_le' => $jour]);
$db1->exec('COMMIT');
echo "Client 1 : réservation insérée puis COMMIT\n";

// Maintenant que le verrou est relâché, client 2 réessaie via la méthode protégée
$resultat2 = Reservation::reserver($db2, $saisie, $jour);
echo "Client 2 (après COMMIT du client 1) : " . ($resultat2['ok'] ? 'ACCEPTÉ (problème)' : 'REFUSÉ') . "\n";
if (!empty($resultat2['erreurs'])) {
    echo "  -> " . implode(' | ', $resultat2['erreurs']) . "\n";
}
echo "  -> message : " . $resultat2['message'] . "\n";

$totalB = compter($db2, $idBungalow, $arrivee, $depart);
echo "Réservations CONFIRMEE finales sur le créneau : $totalB (attendu : 1)\n";

@unlink($chemin);
