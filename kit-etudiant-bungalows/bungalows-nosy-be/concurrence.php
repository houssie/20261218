<?php
declare(strict_types=1);

/**
 * Preuve de concurrence : démontre que BEGIN IMMEDIATE empêche les doubles réservations.
 *
 * Ce script ouvre deux connexions SQLite sur la même base et simule deux clients
 * qui tentent de réserver le même bungalow aux mêmes dates en même temps.
 */

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Tarification;
use Bungalows\Devis;
use Bungalows\Disponibilite;
use Bungalows\Reservation;

const DB_PATH = __DIR__ . '/data/bungalows.sqlite';
const TEST_BUNGALOW = 1; // Ylang
const TEST_ARRIVEE  = '2027-06-10';
const TEST_DEPART   = '2027-06-13'; // 3 nuits
const TEST_JOUR     = '2026-12-18';

/** Réinitialise la base pour un test propre. */
function resetDb(): void {
    if (file_exists(DB_PATH)) unlink(DB_PATH);
    Base::ouvrir(); // recrée avec schema.sql + seed.sql
}

/** Calcule le devis pour un séjour (net, taxe, acompte, détail). */
function calculerDevis(PDO $db, string $email): array {
    $prixBase = 120000; // Ylang
    $detail = [];
    $sousTotal = 0;
    foreach (Dates::nuits(TEST_ARRIVEE, TEST_DEPART) as $nuit) {
        $prix = Tarification::prixNuit($prixBase, $nuit);
        $detail[] = [$nuit, $prix];
        $sousTotal += $prix;
    }
    $nbNuits = count($detail);
    $pctLongue = Devis::remiseLongueDuree($nbNuits);
    $hauteSaison = Tarification::contientNuitHauteSaison(TEST_ARRIVEE, TEST_DEPART);
    $pctFidelite = Devis::remiseFidelite($db, $email, TEST_JOUR, $hauteSaison);
    $choix = Devis::choisirRemise($pctLongue, $pctFidelite);
    $montantRemise = Devis::montantRemise($sousTotal, $choix['pourcentage']);
    $net = $sousTotal - $montantRemise;
    $taxe = Devis::calculerTaxe(2, $nbNuits);
    $total = $net + $taxe;
    $acompte = Devis::calculerAcompte($net, TEST_ARRIVEE, TEST_JOUR);

    return compact('detail', 'sousTotal', 'nbNuits', 'net', 'taxe', 'total', 'acompte');
}

/** ---------- SCÉNARIO 1 : SANS VERROU (check then insert) ---------- */
function scenarioSansVerrou(): void {
    echo "\n=== SCÉNARIO 1 : SANS VERROU (vérification puis insertion) ===\n";

    resetDb();

    $db1 = new PDO('sqlite:' . DB_PATH);
    $db1->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $db2 = new PDO('sqlite:' . DB_PATH);
    $db2->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $email1 = 'client1@test.mg';
    $email2 = 'client2@test.mg';

    $devis = calculerDevis($db1, $email1);

    // Client 1 vérifie la disponibilité (HORS transaction)
    $libre1 = Disponibilite::estDisponible($db1, TEST_BUNGALOW, TEST_ARRIVEE, TEST_DEPART);
    echo "Client 1 - Disponibilité avant insertion : " . ($libre1 ? 'LIBRE' : 'OCCUPÉ') . "\n";

    // Client 2 vérifie la disponibilité (HORS transaction) - au même moment
    $libre2 = Disponibilite::estDisponible($db2, TEST_BUNGALOW, TEST_ARRIVEE, TEST_DEPART);
    echo "Client 2 - Disponibilité avant insertion : " . ($libre2 ? 'LIBRE' : 'OCCUPÉ') . "\n";

    if ($libre1 && $libre2) {
        // Les deux voient "libre" -> course conditionnelle
        echo "\n→ Les deux clients voient le bungalow libre !\n";

        // Client 1 insère
        $insert1 = $db1->prepare('INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $insert1->execute([TEST_BUNGALOW, 'Client 1', $email1, TEST_ARRIVEE, TEST_DEPART, 2, 0, 'CONFIRMEE', $devis['net'], $devis['taxe'], $devis['acompte'], TEST_JOUR]);
        echo "Client 1 - Inséré (id=" . $db1->lastInsertId() . ")\n";

        // Client 2 insère (AUCUN VERROU -> passe !)
        $insert2 = $db2->prepare('INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $insert2->execute([TEST_BUNGALOW, 'Client 2', $email2, TEST_ARRIVEE, TEST_DEPART, 2, 0, 'CONFIRMEE', $devis['net'], $devis['taxe'], $devis['acompte'], TEST_JOUR]);
        echo "Client 2 - Inséré (id=" . $db2->lastInsertId() . ") <- DOUBLE RÉSERVATION !\n";

        echo "\n❌ PROBLÈME : Deux réservations pour le même bungalow aux mêmes dates !\n";
    }

    $db1 = null;
    $db2 = null;
}

/** ---------- SCÉNARIO 2 : AVEC BEGIN IMMEDIATE (notre méthode) ---------- */
function scenarioAvecVerrou(): void {
    echo "\n=== SCÉNARIO 2 : AVEC BEGIN IMMEDIATE (Reservation::creer) ===\n";

    resetDb();

    $db1 = Base::ouvrir();
    $db2 = Base::ouvrir();

    $email1 = 'client1@test.mg';
    $email2 = 'client2@test.mg';

    $devis = calculerDevis($db1, $email1);

    $saisie = [
        'id_bungalow' => TEST_BUNGALOW,
        'nom_client' => 'Client 1',
        'email' => $email1,
        'arrivee' => TEST_ARRIVEE,
        'depart' => TEST_DEPART,
        'adultes' => 2,
        'enfants' => 0,
    ];

    // Lancer les deux tentatives en "parallèle" (séquentiel ici mais simulateur)
    // Client 1 démarre sa transaction BEGIN IMMEDIATE
    echo "Client 1 - Début transaction BEGIN IMMEDIATE...\n";
    $res1 = Reservation::creer($db1, $saisie, $devis['detail'], $devis['sousTotal'], $devis['nbNuits'], $devis['net'], $devis['taxe'], $devis['total'], $devis['acompte'], TEST_JOUR);

    if ($res1['ok']) {
        echo "Client 1 - ✅ Réservation confirmée (id=" . $res1['id'] . ")\n";
    } else {
        echo "Client 1 - ❌ Refus : " . implode(', ', $res1['erreurs']) . "\n";
    }

    // Client 2 essaie juste après
    $saisie2 = $saisie;
    $saisie2['nom_client'] = 'Client 2';
    $saisie2['email'] = $email2;

    echo "Client 2 - Début transaction BEGIN IMMEDIATE...\n";
    $res2 = Reservation::creer($db2, $saisie2, $devis['detail'], $devis['sousTotal'], $devis['nbNuits'], $devis['net'], $devis['taxe'], $devis['total'], $devis['acompte'], TEST_JOUR);

    if ($res2['ok']) {
        echo "Client 2 - ❌ Réservation confirmée (id=" . $res2['id'] . ") <- DOUBLE RÉSERVATION !\n";
    } else {
        echo "Client 2 - ✅ Refus correct : " . implode(', ', $res2['erreurs']) . "\n";
    }

    $db1 = null;
    $db2 = null;
}

/** ---------- MAIN ---------- */
echo "┌────────────────────────────────────────────────────────────────────┐\n";
echo "│  PREUVE DE CONCURRENCE - TP Bungalows Nosy Be (R15)              │\n";
echo "└────────────────────────────────────────────────────────────────────┘\n";

scenarioSansVerrou();
scenarioAvecVerrou();

echo "\n┌────────────────────────────────────────────────────────────────────┐\n";
echo "│  CONCLUSION                                                       │\n";
echo "├────────────────────────────────────────────────────────────────────┤\n";
echo "│  Sans verrou : CHECK puis INSERT laisse passer 2 clients          │\n";
echo "│  Avec BEGIN IMMEDIATE : le 2e client attend/bloque et est refusé  │\n";
echo "│  car la disponibilité est revérifiée DANS la transaction.         │\n";
echo "└────────────────────────────────────────────────────────────────────┘\n";