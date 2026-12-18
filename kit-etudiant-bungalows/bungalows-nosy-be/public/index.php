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
use Bungalows\Tarification;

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

    $erreurs = ValidationDates::verifierDatesReelles($arrivee, $depart);

    $libre = Disponibilite::estDisponible($db, $idBungalow, $arrivee, $depart);
    if (!$libre) {
        $erreurs[] = 'Bungalow indisponible pour ces dates.';
    }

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

    $erreurs = ValidationDates::verifierArriveeNonPassee($saisie['arrivee'], jourDuFormulaire());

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

    $erreurs = ValidationDates::verifierDepartApresArrivee($saisie['arrivee'], $saisie['depart']);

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

    $erreurs = array_merge(
        $erreurs,
        ValidationSejour::verifierAuMoinsUnAdulte($saisie['adultes'])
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

    page([
        'saisie' => $saisie,
        'resultat' => [
            'erreurs' => [],
            'lignes' => [['Sous-total des nuits', $sousTotal]],
            'detail' => $detail,
            'reservable' => true,
        ],
        'message' => [
            'type' => 'ok',
            'texte' => 'Demande acceptable.',
        ],
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    page([
        'saisie' => $saisie,
        'message' => [
            'type' => 'erreur',
            'texte' => 'La réservation n’est pas encore implémentée.',
        ],
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    page([
        'message' => [
            'type' => 'erreur',
            'texte' => 'L’annulation de la réservation n’est pas encore implémentée.',
        ],
    ]);
});

Flight::start();
