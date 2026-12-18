<?php

declare(strict_types=1);

namespace App;

/**
 * T5 : calcul du montant d'une réservation.
 * Ordre : base -> majoration (R5) -> remise (R6) -> arrondi (R7).
 * Tout est en entiers (Ariary), avec intdiv.
 */
final class Prix
{
    public static function calculerMontant(
        int $prixCouvert,
        int $couverts,
        string $dateDebut,
        string $dateFin,
        string $dateJour
    ): int {
        $nbJours = Disponibilite::ecartJours($dateDebut, $dateFin) + 1;
        $repas = $couverts * $nbJours;

        // R5 : prix de base, puis +10 % de la base si l'écart est de 2 à 4 jours
        $base = $repas * $prixCouvert;
        $montant = $base;
        $ecart = Disponibilite::ecartJours($dateJour, $dateDebut);
        if ($ecart >= 2 && $ecart <= 4) {
            $montant = $montant + intdiv($base * 10, 100);
        }

        // R6 : si repas >= 100, -10 % du montant obtenu après la majoration
        if ($repas >= 100) {
            $montant = $montant - intdiv($montant * 10, 100);
        }

        // R7 : arrondi à la centaine supérieure (un montant rond ne change pas)
        return self::arrondirCentaine($montant);
    }

    public static function arrondirCentaine(int $montant): int
    {
        if ($montant % 100 !== 0) {
            $montant = (intdiv($montant, 100) + 1) * 100;
        }

        return $montant;
    }
}