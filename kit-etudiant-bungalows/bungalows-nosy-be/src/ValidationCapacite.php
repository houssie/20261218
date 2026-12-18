<?php
declare(strict_types=1);

namespace Bungalows;

/** Vérifie le nombre de places occupées par les adultes et les enfants. */
final class ValidationCapacite
{
    /**
     * Deux enfants de moins de 12 ans occupent une place.
     * Le résultat est arrondi à l'entier supérieur.
     */
    public static function verifier(int $adultes, int $enfants, int $capacite): array
    {
        $placesOccupees = $adultes + intdiv($enfants + 1, 2);

        if ($placesOccupees > $capacite) {
            return [sprintf(
                'Capacité dépassée : %d places demandées pour %d disponibles.',
                $placesOccupees,
                $capacite
            )];
        }

        return [];
    }
}
