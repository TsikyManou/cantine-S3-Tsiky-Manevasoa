<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;
final class Disponibilite
{
    public const MAX_PAR_JOUR = 120;
    public static function ecartJours(string $date1, string $date2): int
    {
        $a = new DateTime($date1);
        $b = new DateTime($date2);

        return (int) $a->diff($b)->format('%r%a');
    }

 
    public static function verifierR3(string $dateJour, string $dateDebut): ?string
    {
        if (self::ecartJours($dateJour, $dateDebut) < 2) {
            return 'R3 : le premier jour doit être au moins 2 jours après la date du jour (' . $dateJour . ').';
        }

        return null;
    }


    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour"
        );
        $stmt->execute([':jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    public static function verifierR4(PDO $pdo, string $dateDebut, string $dateFin, int $couverts): ?string
    {
        $jour = new DateTime($dateDebut);
        $fin = new DateTime($dateFin);

        while ($jour <= $fin) {
            $texte = $jour->format('Y-m-d');
            $deja = self::couvertsReserves($pdo, $texte);

            if ($deja + $couverts > self::MAX_PAR_JOUR) {
                $reste = max(0, self::MAX_PAR_JOUR - $deja);
                return 'R4 : le ' . $texte . ', il reste seulement ' . $reste . ' couvert(s) disponible(s).';
            }

            $jour->modify('+1 day');
        }

        return null;
    }
}