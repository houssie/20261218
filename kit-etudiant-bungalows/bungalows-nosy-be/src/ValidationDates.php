<?php
declare(strict_types=1);

namespace Bungalows;

/** Vérifications de base sur les dates saisies pour un séjour. */
final class ValidationDates
{
    /**
     * Retourne un seul refus si l'arrivée ou le départ n'est pas une vraie date
     * au format AAAA-MM-JJ.
     */
    public static function verifierDatesReelles(string $arrivee, string $depart): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null) {
            return ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }

        return [];
    }

    /** Refuse une arrivée antérieure à la date du jour simulée. */
    public static function verifierArriveeNonPassee(string $arrivee, string $jour): array
    {
        if (Dates::lire($arrivee) !== null && Dates::lire($jour) !== null && $arrivee < $jour) {
            return ['La date d’arrivée ne peut pas être dans le passé.'];
        }

        return [];
    }

    /** Refuse un départ le jour de l'arrivée ou avant l'arrivée. */
    public static function verifierDepartApresArrivee(string $arrivee, string $depart): array
    {
        if (Dates::lire($arrivee) !== null && Dates::lire($depart) !== null && $depart <= $arrivee) {
            return ['La date de départ doit être strictement après la date d’arrivée.'];
        }

        return [];
    }
}
