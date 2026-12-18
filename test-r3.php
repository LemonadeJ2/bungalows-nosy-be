<?php
declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Validation;

$db = Base::ouvrir();
$jour = '2026-12-18';

$cas = [
    ['Ylang 2/1', 1, '2027-02-10', '2027-02-13', 2, 1],
    ['Vanille 2/4', 2, '2027-02-10', '2027-02-13', 2, 4],
    ['Vanille 2/5', 2, '2027-02-10', '2027-02-13', 2, 5],
    ['Bungalow id 99', 99, '2027-02-10', '2027-02-13', 2, 0],
    ['Enfants -1', 2, '2027-02-10', '2027-02-13', 2, -1],
    ['R1 gardé : 30/02', 2, '2027-02-30', '2027-03-04', 2, 5],
];

foreach ($cas as [$nom, $id, $arrivee, $depart, $adultes, $enfants]) {
    $refus = Validation::verifier([
        'id_bungalow' => $id,
        'arrivee' => $arrivee,
        'depart' => $depart,
        'adultes' => $adultes,
        'enfants' => $enfants,
    ], $jour, $db);

    printf("%-20s : %s\n", $nom, $refus === [] ? 'ACCEPTÉ' : 'REFUS — ' . implode(' | ', $refus));
}