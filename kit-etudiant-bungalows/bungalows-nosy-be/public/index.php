<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\ValidationDates;
use Bungalows\Disponibilite;
use Bungalows\ValidationCapacite;
use Bungalows\ValidationSejour;
use Bungalows\Dates;
use Bungalows\Devis;
use Bungalows\Tarification;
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

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $db = Base::ouvrir();
    $idBungalow = $saisie['id_bungalow'];
    $arrivee = $saisie['arrivee'];
    $depart = $saisie['depart'];
    $jour = jourDuFormulaire();

    $erreurs = [];

    // R1 : dates réelles
    $erreurs = array_merge($erreurs, ValidationDates::verifierDatesReelles($arrivee, $depart));

    // R1 : arrivée pas dans le passé
    $erreurs = array_merge($erreurs, ValidationDates::verifierArriveeNonPassee($arrivee, $jour));

    // R1 : départ strictement après l'arrivée
    $erreurs = array_merge($erreurs, ValidationDates::verifierDepartApresArrivee($arrivee, $depart));

    // R4 : durée max 30 nuits
    $erreurs = array_merge($erreurs, ValidationSejour::verifierDureeMaximale($arrivee, $depart));

    // R4 : au moins un adulte
    $erreurs = array_merge($erreurs, ValidationSejour::verifierAuMoinsUnAdulte($saisie['adultes']));

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $erreurs = ValidationSejour::verifierDureeMaximale(
        $saisie['arrivee'],
        $saisie['depart']
    );

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $erreurs = Tarification::verifierDureeMinimale(
        $saisie['arrivee'],
        $saisie['depart']
    );

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $db = Base::ouvrir();
    $bungalow = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
    $bungalow->bindValue(':id', $saisie['id_bungalow'], \PDO::PARAM_INT);
    $bungalow->execute();
    $bungalow = $bungalow->fetch();

    if ($bungalow === false) {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => ['Le bungalow demandé n’existe pas.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $erreurs = ValidationCapacite::verifier(
        $saisie['adultes'],
        $saisie['enfants'],
        (int) $bungalow['capacite']
    );

    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $libre = Disponibilite::estDisponible(
        $db,
        $saisie['id_bungalow'],
        $saisie['arrivee'],
        $saisie['depart']
    );

    if (!$libre) {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => ['Bungalow indisponible pour ces dates.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $detail = [];
    $sousTotal = 0;

    foreach (Dates::nuits($saisie['arrivee'], $saisie['depart']) as $nuit) {
        $prix = Tarification::prixNuit((int) $bungalow['prix_base'], $nuit);
        $detail[] = [$nuit, $prix];
        $sousTotal += $prix;
    }

    $nbNuits = count($detail);

    // R8 : remise de longue durée
    $pctLongue = Devis::remiseLongueDuree($nbNuits);

    // R9 : remise de fidélité (sauf si haute saison)
    $hauteSaison = Tarification::contientNuitHauteSaison($saisie['arrivee'], $saisie['depart']);
    $pctFidelite = Devis::remiseFidelite($db, $saisie['email'], $jour, $hauteSaison);

    // R10 : choisir la plus forte (longue durée l'emporte à égalité)
    $choix = Devis::choisirRemise($pctLongue, $pctFidelite);
    $pctRemise = $choix['pourcentage'];
    $typeRemise = $choix['type'];

    // Montant de la remise en ariary
    $montantRemise = Devis::montantRemise($sousTotal, $pctRemise);

    // Net = sous-total - remise
    $net = $sousTotal - $montantRemise;

    // R11 : taxe de séjour
    $taxe = Devis::calculerTaxe($saisie['adultes'], $nbNuits);

    // Total = net + taxe
    $total = $net + $taxe;

    // R12 : acompte
    $acompte = Devis::calculerAcompte($net, $saisie['arrivee'], $jour);

    $lignes = [
        ['Nombre de nuits', $nbNuits],
        ['Sous-total des nuits', $sousTotal],
    ];

    if ($typeRemise === 'aucune') {
        $lignes[] = ['Remise', 'aucune'];
    } elseif ($typeRemise === 'longue_duree') {
        $lignes[] = ['Remise longue durée (' . $pctRemise . ' %)', $montantRemise];
    } else {
        $lignes[] = ['Remise fidélité (' . $pctRemise . ' %)', $montantRemise];
    }

    $lignes[] = ['Net', $net];
    $lignes[] = ['Taxe de séjour', $taxe];
    $lignes[] = ['Total', $total];
    $lignes[] = ['Acompte', $acompte];

    page([
        'saisie' => $saisie,
        'resultat' => [
            'erreurs' => [],
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => true,
        ],
        'message' => [
            'type' => 'ok',
            'texte' => 'Devis calculé.',
        ],
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $db = Base::ouvrir();
    $idBungalow = $saisie['id_bungalow'];
    $arrivee = $saisie['arrivee'];
    $depart = $saisie['depart'];
    $jour = jourDuFormulaire();

    // Recalculer le devis pour obtenir net, taxe, total, acompte, detail
    $bungalowStmt = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
    $bungalowStmt->bindValue(':id', $idBungalow, \PDO::PARAM_INT);
    $bungalowStmt->execute();
    $bungalow = $bungalowStmt->fetch();

    if ($bungalow === false) {
        page([
            'saisie' => $saisie,
            'message' => ['type' => 'erreur', 'texte' => 'Le bungalow demandé n\'existe pas.'],
        ]);
        return;
    }

    $detail = [];
    $sousTotal = 0;
    foreach (Dates::nuits($arrivee, $depart) as $nuit) {
        $prix = Tarification::prixNuit((int) $bungalow['prix_base'], $nuit);
        $detail[] = [$nuit, $prix];
        $sousTotal += $prix;
    }

    $nbNuits = count($detail);
    $pctLongue = Devis::remiseLongueDuree($nbNuits);
    $hauteSaison = Tarification::contientNuitHauteSaison($arrivee, $depart);
    $pctFidelite = Devis::remiseFidelite($db, $saisie['email'], $jour, $hauteSaison);
    $choix = Devis::choisirRemise($pctLongue, $pctFidelite);
    $pctRemise = $choix['pourcentage'];
    $montantRemise = Devis::montantRemise($sousTotal, $pctRemise);
    $net = $sousTotal - $montantRemise;
    $taxe = Devis::calculerTaxe($saisie['adultes'], $nbNuits);
    $total = $net + $taxe;
    $acompte = Devis::calculerAcompte($net, $arrivee, $jour);

    $resultat = Reservation::creer(
        $db,
        $saisie,
        $detail,
        $sousTotal,
        $nbNuits,
        $net,
        $taxe,
        $total,
        $acompte,
        $jour
    );

    if ($resultat['ok']) {
        page([
            'message' => [
                'type' => 'ok',
                'texte' => 'Réservation enregistrée (n°' . $resultat['id'] . '). Acompte versé : ' . $acompte . ' Ar.',
            ],
        ]);
    } else {
        page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => $resultat['erreurs'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
    }
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $db = Base::ouvrir();
    $stmt = $db->prepare('SELECT * FROM reservation WHERE id = :id');
    $stmt->bindValue(':id', (int) $id, \PDO::PARAM_INT);
    $stmt->execute();
    $reservation = $stmt->fetch();

    if ($reservation === false) {
        page(['message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.']]);
        return;
    }

    $dateAnnulation = jourDuFormulaire();
    $erreurs = Annulation::verifierReservation($reservation, $dateAnnulation);

    if ($erreurs !== []) {
        page([
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $resultat = Annulation::calculerResultat($reservation, $dateAnnulation);
    $update = $db->prepare('UPDATE reservation
        SET statut = \'ANNULEE\', penalite = :penalite,
            remboursement = :remboursement, annulee_le = :annulee_le
        WHERE id = :id AND statut = \'CONFIRMEE\'');
    $update->bindValue(':penalite', $resultat['penalite'], \PDO::PARAM_INT);
    $update->bindValue(':remboursement', $resultat['remboursement'], \PDO::PARAM_INT);
    $update->bindValue(':annulee_le', $dateAnnulation, \PDO::PARAM_STR);
    $update->bindValue(':id', (int) $id, \PDO::PARAM_INT);
    $update->execute();

    page([
        'message' => [
            'type' => 'ok',
            'texte' => 'Réservation annulée. Pénalité : '
                . $resultat['penalite'] . ' Ar ; remboursement : '
                . $resultat['remboursement'] . ' Ar ; reste dû : '
                . $resultat['reste'] . ' Ar.',
        ],
    ]);
    return;

    page([
        'message' => [
            'type' => 'erreur',
            'texte' => 'L’annulation de la réservation n’est pas encore implémentée.',
        ],
    ]);
});

Flight::start();
