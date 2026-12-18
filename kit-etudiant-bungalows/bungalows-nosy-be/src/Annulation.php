<?php
declare(strict_types=1);

namespace Bungalows;

/** Règles de calcul des pénalités d’annulation. */
final class Annulation
{
    /**
     * Retourne le pourcentage de pénalité selon la date d'annulation.
     * Seule la saison de la nuit d'arrivée est prise en compte.
     */
    public static function pourcentagePenalite(string $dateAnnulation, string $arrivee): int
    {
        $joursAvant = Dates::ecartJours($dateAnnulation, $arrivee);
        $hauteSaison = Tarification::coefficientSaison($arrivee) === 150;

        if ($hauteSaison) {
            if ($joursAvant >= 28) {
                return 0;
            }

            if ($joursAvant >= 14) {
                return 30;
            }

            if ($joursAvant >= 4) {
                return 70;
            }

            return 100;
        }

        if ($joursAvant >= 14) {
            return 0;
        }

        if ($joursAvant >= 7) {
            return 30;
        }

        if ($joursAvant >= 2) {
            return 70;
        }

        return 100;
    }

    /** Calcule la pénalité sur le net et l'arrondit à l'ariary près. */
    public static function montantPenalite(int $net, int $pourcentage): int
    {
        return intdiv($net * $pourcentage + 50, 100);
    }

    /** Calcule le montant remboursé au client. */
    public static function remboursement(int $verse, int $penalite): int
    {
        return max(0, $verse - $penalite);
    }

    /** Calcule le montant restant dû par le client. */
    public static function resteDu(int $verse, int $penalite): int
    {
        return max(0, $penalite - $verse);
    }

    /** Vérifie les conditions nécessaires avant d'annuler une réservation. */
    public static function verifierReservation(array $reservation, string $dateAnnulation): array
    {
        if (Dates::lire($dateAnnulation) === null) {
            return ['La date d’annulation doit être une vraie date au format AAAA-MM-JJ.'];
        }

        if (($reservation['statut'] ?? null) !== 'CONFIRMEE') {
            return ['Cette réservation est déjà annulée.'];
        }

        if ($dateAnnulation >= $reservation['depart']) {
            return ['La réservation ne peut pas être annulée à la date du départ ou après.'];
        }

        return [];
    }

    /** Retourne tous les montants nécessaires à l'enregistrement de l'annulation. */
    public static function calculerResultat(array $reservation, string $dateAnnulation): array
    {
        $pourcentage = self::pourcentagePenalite($dateAnnulation, $reservation['arrivee']);
        $penalite = self::montantPenalite((int) $reservation['net'], $pourcentage);
        $verse = (int) $reservation['verse'];

        return [
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => self::remboursement($verse, $penalite),
            'reste' => self::resteDu($verse, $penalite),
        ];
    }
}
