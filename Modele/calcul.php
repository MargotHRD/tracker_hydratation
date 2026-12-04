<?php
// calcul.php
declare(strict_types=1);

function objectif_eau_ml(float $poids_kg, int $minutes_activite, bool $chaud): int
{
    $base = 35 * $poids_kg;                        // heuristique : 35 mL par kg
    $activite = ($minutes_activite / 60) * 500;    // ~500 mL par heure d'effort (arbitraire)
    $chaleur = $chaud ? 500 : 0;                   // forfait chaleur (arbitraire)
    return (int) round($base + $activite + $chaleur, -1); // arrondi à 10 mL
}