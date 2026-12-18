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

    /** Retourne 120 pour une nuit de vendredi/samedi, sinon 100. */
    public static function coefficientWeekEnd(string $date): int
    {
        $jour = Dates::lire($date);

        if ($jour === null) {
            throw new InvalidArgumentException('Date invalide pour déterminer le week-end.');
        }

        $numeroJour = (int) $jour->format('N');

        return $numeroJour >= 5 && $numeroJour <= 6 ? 120 : 100;
    }

    /** Calcule le prix arrondi d'une nuit selon sa saison et son jour. */
    public static function prixNuit(int $prixBase, string $date): int
    {
        $coefficient = self::coefficientSaison($date) * self::coefficientWeekEnd($date);

        // Le + 5000 réalise un arrondi à l'ariary près, avec 0,5 vers le haut.
        return intdiv($prixBase * $coefficient + 5000, 10000);
    }

    /** Indique si le séjour contient une nuit du 24 décembre au 1er janvier inclus. */
    public static function contientNuitDeNoel(string $arrivee, string $depart): bool
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $moisJour = substr($nuit, 5);

            if ($moisJour >= '12-24' || $moisJour <= '01-01') {
                return true;
            }
        }

        return false;
    }
}
