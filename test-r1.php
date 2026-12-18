<?php
declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Validation;

$db = Base::enMemoire(); // pas besoin de base : R1 ne lit pas la DB
$jour = '2026-12-18';

$cas = [
    ['30 février',        '2027-02-30', '2027-03-04'],
    ['départ = arrivée',  '2027-02-10', '2027-02-10'],
    ['arrivée passée',    '2026-12-10', '2026-12-12'],
    ['arrivée aujourd hui','2026-12-18','2026-12-20'],
    ['séjour normal',     '2027-02-10', '2027-02-13'],
];

foreach ($cas as [$nom, $arrivee, $depart]) {
    $refus = Validation::verifier(
        ['arrivee' => $arrivee, 'depart' => $depart],
        $jour,
        $db
    );
    printf("%-22s : %s\n", $nom, $refus === [] ? 'ACCEPTÉ' : 'REFUS — ' . implode(' | ', $refus));
}