<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** Règles de tarification liées aux saisons. */
final class Tarification
{
    /** Retourne le coefficient de saison : 100, 120 ou 150. */
    public static function coefficientSaison(string $date): int
    {
        if (Dates::lire($date) === null) {
            throw new InvalidArgumentException('Date invalide pour déterminer la saison.');
        }

        $moisJour = substr($date, 5);

        if (
            ($moisJour >= '07-15' && $moisJour <= '09-15')
            || $moisJour >= '12-15'
            || $moisJour <= '01-05'
        ) {
            return 150;
        }

        if (
            ($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')
        ) {
            return 120;
        }

        return 100;
    }
}
