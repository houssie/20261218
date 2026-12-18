<?php
declare(strict_types=1);

namespace Bungalows;

/** Vérifications générales concernant les occupants et la durée d’un séjour. */
final class ValidationSejour
{
    /** Un séjour doit compter au moins un adulte. */
    public static function verifierAuMoinsUnAdulte(int $adultes): array
    {
        if ($adultes < 1) {
            return ['Le séjour doit compter au moins un adulte.'];
        }

        return [];
    }

    /** Un séjour ne peut pas dépasser 30 nuits. */
    public static function verifierDureeMaximale(string $arrivee, string $depart): array
    {
        if (Dates::lire($arrivee) !== null && Dates::lire($depart) !== null) {
            $nuits = Dates::ecartJours($arrivee, $depart);

            if ($nuits > 30) {
                return ['Un séjour ne peut pas dépasser 30 nuits.'];
            }
        }

        return [];
    }
}
