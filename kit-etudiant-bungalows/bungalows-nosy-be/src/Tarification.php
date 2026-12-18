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

    /** Indique si le séjour contient au moins une nuit de haute saison. */
    public static function contientNuitHauteSaison(string $arrivee, string $depart): bool
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (self::coefficientSaison($nuit) === 150) {
                return true;
            }
        }

        return false;
    }

    /** Retourne le nombre minimal de nuits exigé par le séjour. */
    public static function dureeMinimale(string $arrivee, string $depart): int
    {
        if (self::contientNuitDeNoel($arrivee, $depart)) {
            return 5;
        }

        if (self::contientNuitHauteSaison($arrivee, $depart)) {
            return 3;
        }

        return 1;
    }

    /** Retourne un refus si le séjour est plus court que sa durée minimale. */
    public static function verifierDureeMinimale(string $arrivee, string $depart): array
    {
        $nuits = Dates::ecartJours($arrivee, $depart);
        $minimum = self::dureeMinimale($arrivee, $depart);

        if ($nuits < $minimum) {
            return [sprintf(
                'Séjour trop court : %d nuit(s) minimum sont nécessaires.',
                $minimum
            )];
        }

        return [];
    }
}
