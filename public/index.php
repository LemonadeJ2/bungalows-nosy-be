<?php

declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Validation;
use Bungalows\Tarif;
use Bungalows\Dates;
use Bungalows\Reservation;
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

    $erreurs = Validation::verifier($saisie, $jour, $db);
    if ($erreurs === []) {
        // R7 (séjour minimal) et R2 (disponibilité) : contrôlés seulement si la demande est valide,
        // et peuvent s'afficher ensemble (§2.4).
        $erreursR7 = Validation::verifierSejourMinimal($saisie);
        $erreursR2 = Disponibilite::estLibre(
            $db,
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        );
        $erreurs = array_merge($erreursR7, $erreursR2);
    }

    // Bonus A 
    $datesValides = Dates::lire($saisie['arrivee']) !== null
        && Dates::lire($saisie['depart']) !== null
        && Dates::lire($jour) !== null;
    $nuitsDemandees = $datesValides
        ? Dates::ecartJours($saisie['arrivee'], $saisie['depart'])
        : 0;

    $prochaine = null;
    if ($nuitsDemandees > 0) {
        $debutRecherche = max($saisie['arrivee'], $jour); 
        $prochaine = Disponibilite::prochaineArriveeLibre(
            $db,
            $saisie['id_bungalow'],
            $debutRecherche,
            $nuitsDemandees
        );
    }

    $texteProchaine = $prochaine === null
        ? 'aucune dans un an'
        : $prochaine . ' (' . $nuitsDemandees . ' nuits)';

    $resultat = [
        'erreurs' => $erreurs,
        'lignes' => [['Prochaine arrivée libre', $texteProchaine]],
        'detail' => [],
        'reservable' => false,
    ];

    if ($erreurs === []) {
        $devis = Reservation::calculerDevis($db, $saisie, $jour); // R5-R12 dont R9

        $libelleRemise = 'aucune';
        if ($devis['remise']['pourcentage'] > 0) {
            $libelleRemise = $devis['remise']['type'] . ' ' . $devis['remise']['pourcentage']
                . ' % (-' . number_format($devis['remise']['montant'], 0, ',', ' ') . ' Ar)';
        }

        $resultat['detail'] = $devis['detail'];
        $resultat['lignes'] = array_merge($resultat['lignes'], [
            ['Statut', 'Demande acceptable'],
            ['Nombre de nuits', $devis['nbNuits']],
            ['Sous-total (saisons)', $devis['sousTotal']],
            ['Remise', $libelleRemise],
            ['Net', $devis['net']],
            ['Taxe de séjour', $devis['taxe']],
            ['Total', $devis['total']],
            ['Acompte à verser', $devis['acompte']],
        ]);
        $resultat['reservable'] = true;
    }

    page(['saisie' => $saisie, 'resultat' => $resultat, 'jour' => $jour]);
});

Flight::route('POST /reserver', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();

    $resultatReservation = Reservation::reserver($db, $saisie, $jour);

    if ($resultatReservation['ok']) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'message' => ['type' => 'ok', 'texte' => $resultatReservation['message']],
        ]);
        return;
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $resultatReservation['erreurs'],
            'lignes' => [],
            'detail' => [],
            'reservable' => false,
        ],
        'message' => ['type' => 'erreur', 'texte' => $resultatReservation['message']],
    ]);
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



Flight::start();
