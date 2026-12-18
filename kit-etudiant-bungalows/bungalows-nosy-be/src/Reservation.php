<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Enregistrement d'une réservation dans une transaction verrouillée (R15). */
final class Reservation
{
    /**
     * Enregistre une réservation.
     * Retourne ['ok' => true, 'id' => int] ou ['ok' => false, 'erreurs' => [...]]
     */
    public static function creer(
        PDO $db,
        array $saisie,
        array $detail,
        int $sousTotal,
        int $nbNuits,
        int $net,
        int $taxe,
        int $total,
        int $acompte,
        string $jour
    ): array {
        $idBungalow = $saisie['id_bungalow'];
        $arrivee = $saisie['arrivee'];
        $depart = $saisie['depart'];

        // On vérifie que toutes les validations sont passées
        $erreurs = [];

        // R1 : dates réelles
        $erreurs = array_merge($erreurs, ValidationDates::verifierDatesReelles($arrivee, $depart));
        $erreurs = array_merge($erreurs, ValidationDates::verifierArriveeNonPassee($arrivee, $jour));
        $erreurs = array_merge($erreurs, ValidationDates::verifierDepartApresArrivee($arrivee, $depart));

        // R4 : durée max 30 nuits, au moins un adulte
        $erreurs = array_merge($erreurs, ValidationSejour::verifierDureeMaximale($arrivee, $depart));
        $erreurs = array_merge($erreurs, ValidationSejour::verifierAuMoinsUnAdulte($saisie['adultes']));

        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs];
        }

        // R7 : séjour minimal
        $erreurs = Tarification::verifierDureeMinimale($arrivee, $depart);
        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs];
        }

        // R3 : capacité
        $bungalow = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
        $bungalow->bindValue(':id', $idBungalow, PDO::PARAM_INT);
        $bungalow->execute();
        $bungalow = $bungalow->fetch();

        if ($bungalow === false) {
            return ['ok' => false, 'erreurs' => ['Le bungalow demandé n\'existe pas.']];
        }

        $erreurs = ValidationCapacite::verifier(
            $saisie['adultes'],
            $saisie['enfants'],
            (int) $bungalow['capacite']
        );
        if ($erreurs !== []) {
            return ['ok' => false, 'erreurs' => $erreurs];
        }

        // R2 : disponibilité (dans la transaction)
        // R15 : transaction BEGIN IMMEDIATE
        try {
            $db->exec('BEGIN IMMEDIATE');

            // Vérifier à nouveau la disponibilité dans la transaction
            $libre = Disponibilite::estDisponible($db, $idBungalow, $arrivee, $depart);
            if (!$libre) {
                $db->exec('ROLLBACK');
                return ['ok' => false, 'erreurs' => ['Bungalow indisponible pour ces dates.']];
            }

            // Insérer la réservation
            $insert = $db->prepare('
                INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, :statut, :net, :taxe, :verse, :cree_le)
            ');
            $insert->bindValue(':id_bungalow', $idBungalow, PDO::PARAM_INT);
            $insert->bindValue(':nom_client', $saisie['nom_client'], PDO::PARAM_STR);
            $insert->bindValue(':email', strtoupper(trim($saisie['email'])), PDO::PARAM_STR);
            $insert->bindValue(':arrivee', $arrivee, PDO::PARAM_STR);
            $insert->bindValue(':depart', $depart, PDO::PARAM_STR);
            $insert->bindValue(':adultes', $saisie['adultes'], PDO::PARAM_INT);
            $insert->bindValue(':enfants', $saisie['enfants'], PDO::PARAM_INT);
            $insert->bindValue(':statut', 'CONFIRMEE', PDO::PARAM_STR);
            $insert->bindValue(':net', $net, PDO::PARAM_INT);
            $insert->bindValue(':taxe', $taxe, PDO::PARAM_INT);
            $insert->bindValue(':verse', $acompte, PDO::PARAM_INT);
            $insert->bindValue(':cree_le', $jour, PDO::PARAM_STR);
            $insert->execute();

            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');

            return ['ok' => true, 'id' => $id];

        } catch (\Throwable $e) {
            $db->exec('ROLLBACK');
            return ['ok' => false, 'erreurs' => ['Erreur lors de l\'enregistrement : ' . $e->getMessage()]];
        }
    }
}