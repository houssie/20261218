<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    /** Indique si le bungalow est libre pour le séjour [arrivee, depart[. */
    public static function estDisponible(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $idReservationIgnorer = null
    ): bool {
        $sql = <<<'SQL'
            SELECT COUNT(*) AS nb
            FROM (
                SELECT 1 FROM reservation
                WHERE id_bungalow = :id_bungalow
                  AND statut = 'CONFIRMEE'
                  AND (:id_ignore IS NULL OR id <> :id_ignore)
                  AND arrivee < :depart
                  AND depart > :arrivee
                UNION ALL
                SELECT 1 FROM fermeture
                WHERE id_bungalow = :id_bungalow
                  AND debut < :depart
                  AND fin > :arrivee
            ) AS conflits
        SQL;

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':id_bungalow', $idBungalow, PDO::PARAM_INT);
        $stmt->bindValue(':id_ignore', $idReservationIgnorer, PDO::PARAM_INT);
        $stmt->bindValue(':depart', $depart, PDO::PARAM_STR);
        $stmt->bindValue(':arrivee', $arrivee, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn() === 0;
    }
}