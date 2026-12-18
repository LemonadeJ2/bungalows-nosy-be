<?php

declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Validation;
use Bungalows\Tarif;
use Bungalows\Dates;
use Bungalows\Annulation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn() => page());

Flight::route('POST /devis', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();

    // Niveau 1 : R1, R3, R4
    $erreurs = Validation::verifier($saisie, $jour, $db);

    if ($erreurs === []) {
        // R7 et R2
        $erreurs = array_merge(
            $erreurs,
            Validation::verifierSejourMinimal($saisie),
            Disponibilite::estLibre(
                $db,
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart']
            )
        );
    }

    $resultat = [
        'erreurs' => $erreurs,
        'lignes' => [],
        'detail' => [],
        'reservable' => false,
    ];

    if ($erreurs === []) {
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $nbNuits = count($nuits);

        $resultat['detail'] = Tarif::detailNuits(
            $db,
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        );
        $sousTotal = Tarif::sousTotal(
            $db,
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        );

        // R8 + R9 + R10 (Dev B)
        $remiseDuree = Tarif::remiseDuree($nbNuits, $sousTotal);
        $nbSejoursTermines = Tarif::nbSejoursTermines($db, $saisie['email'], $jour);
        $remiseFidelite = Tarif::remiseFidelite(
            $nbSejoursTermines,
            Tarif::contientHauteSaison($nuits),
            $sousTotal
        );
        $remise = Tarif::choisirRemise($remiseDuree, $remiseFidelite);
        $net = $sousTotal - $remise['montant'];

        // R11 (Dev B)
        $taxe = Tarif::taxeSejour((int) $saisie['adultes'], $nbNuits);
        $total = $net + $taxe;

        $acompte = Tarif::acompte($net, $saisie['arrivee'], $jour);

        $libelleRemise = 'aucune';
        if ($remise['pourcentage'] > 0) {
            $libelleRemise = $remise['type'] . ' ' . $remise['pourcentage'] . ' % (-' . number_format($remise['montant'], 0, ',', ' ') . ' Ar)';
        }

        $resultat['lignes'] = [
            ['Statut', 'Demande acceptable'],
            ['Nombre de nuits', $nbNuits],
            ['Sous-total (saisons)', $sousTotal],
            ['Remise', $libelleRemise],
            ['Net', $net],
            ['Taxe de séjour', $taxe],
            ['Total', $total],
            ['Acompte à verser', $acompte],
        ];

    }

    page(['saisie' => $saisie, 'resultat' => $resultat, 'jour' => $jour]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $id = (int) $id;
    $db = Base::ouvrir();
    $jour = jourDuFormulaire();

    if (Dates::lire($jour) === null) {
        page(['message' => ['type' => 'erreur', 'texte' => 'Date d’annulation invalide.'], 'jour' => $jour]);
        return;
    }

    $stmt = $db->prepare('SELECT * FROM reservation WHERE id = ?');
    $stmt->execute([$id]);
    $reservation = $stmt->fetch();

    if ($reservation === false) {
        page(['message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.'], 'jour' => $jour]);
        return;
    }
    if ($reservation['statut'] === 'ANNULEE') {
        page(['message' => ['type' => 'erreur', 'texte' => 'Réservation déjà annulée.'], 'jour' => $jour]);
        return;
    }
    if ($jour >= $reservation['depart']) {
        page(['message' => ['type' => 'erreur', 'texte' => 'Annulation impossible : le séjour est terminé.'], 'jour' => $jour]);
        return;
    }

    $jours = Annulation::joursAvantArrivee($jour, $reservation['arrivee']);
    // R14 : seule la nuit d'arrivée compte, pas le reste du séjour
    $hauteSaison = Tarif::estHauteSaison((string) $reservation['arrivee']);
    $pourcentage = Annulation::pourcentagePenalite($jours, $hauteSaison);
    $penalite = Annulation::penalite((int) $reservation['net'], $pourcentage);
    $remboursement = Annulation::remboursement((int) $reservation['verse'], $penalite);
    $reste = Annulation::resteDu((int) $reservation['verse'], $penalite);

    $update = $db->prepare(
        'UPDATE reservation
            SET statut = \'ANNULEE\', penalite = :penalite,
                remboursement = :remboursement, annulee_le = :jour
          WHERE id = :id'
    );
    $update->execute([
        ':penalite' => $penalite,
        ':remboursement' => $remboursement,
        ':jour' => $jour,
        ':id' => $id,
    ]);

    page([
        'message' => [
            'type' => 'ok',
            'texte' => 'Annulation enregistrée le ' . $jour . ' : pénalité '
                . number_format($penalite, 0, ',', ' ') . ' Ar (' . $pourcentage . ' %), remboursement '
                . number_format($remboursement, 0, ',', ' ') . ' Ar, reste dû '
                . number_format($reste, 0, ',', ' ') . ' Ar.',
        ],
        'jour' => $jour,
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation


Flight::start();
