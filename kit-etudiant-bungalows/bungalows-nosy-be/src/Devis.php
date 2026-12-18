<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Règles de devis : remises, taxe de séjour et acompte (R8 à R12). */
final class Devis
{
    /** Retourne le pourcentage de remise de longue durée (0, 10 ou 15). */
    public static function remiseLongueDuree(int $nbNuits): int
    {
        if ($nbNuits >= 14) {
            return 15;
        }

        if ($nbNuits >= 7) {
            return 10;
        }

        return 0;
    }

    /** Retourne le pourcentage de remise de fidélité (0, 5 ou 8) ou 0 en haute saison. */
    public static function remiseFidelite(
        PDO $db,
        string $email,
        string $jour,
        bool $hauteSaison
    ): int {
        if ($hauteSaison) {
            return 0;
        }

        $emailNorm = strtoupper(trim($email));

        $stmt = $db->prepare('
            SELECT COUNT(*) AS nb
            FROM reservation
            WHERE UPPER(TRIM(email)) = :email
              AND statut = \'CONFIRMEE\'
              AND depart <= :jour
        ');
        $stmt->bindValue(':email', $emailNorm, \PDO::PARAM_STR);
        $stmt->bindValue(':jour', $jour, \PDO::PARAM_STR);
        $stmt->execute();

        $nbSejours = (int) $stmt->fetchColumn();

        if ($nbSejours >= 5) {
            return 8;
        }

        if ($nbSejours >= 2) {
            return 5;
        }

        return 0;
    }

    /**
     * Choisit la remise à appliquer entre durée et fidélité (R10).
     * Retourne ['pourcentage' => int, 'type' => string].
     */
    public static function choisirRemise(int $pctLongue, int $pctFidelite): array
    {
        if ($pctFidelite > $pctLongue) {
            return ['pourcentage' => $pctFidelite, 'type' => 'fidelite'];
        }

        // À égalité ou si la longue durée est plus forte : on garde la longue durée.
        return ['pourcentage' => $pctLongue, 'type' => $pctLongue > 0 ? 'longue_duree' : 'aucune'];
    }

    /** Calcule le montant de la remise en ariary, arrondi à l'ariary le plus proche (0,5 vers le haut). */
    public static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        if ($pourcentage <= 0) {
            return 0;
        }

        return intdiv($sousTotal * $pourcentage + 50, 100);
    }

    /** Calcule la taxe de séjour : 2 000 Ar par adulte et par nuit, sur les 7 premières nuits seulement. */
    public static function calculerTaxe(int $adultes, int $nbNuits): int
    {
        $nuitsTaxables = min($nbNuits, 7);

        return 2000 * $adultes * $nuitsTaxables;
    }

    /**
     * Calcule l'acompte : 30 % du net, arrondi au millier supérieur, sans dépasser le net.
     * Si l'arrivée est dans moins de 7 jours, le net entier est exigé.
     */
    public static function calculerAcompte(int $net, string $arrivee, string $jour): int
    {
        $ecart = Dates::ecartJours($jour, $arrivee);

        if ($ecart < 7) {
            return $net;
        }

        $trentePourCent = intdiv($net * 30, 100);

        // Arrondi au millier supérieur.
        $acompte = intdiv($trentePourCent + 999, 1000) * 1000;

        // Sans dépasser le net.
        return min($acompte, $net);
    }
}
