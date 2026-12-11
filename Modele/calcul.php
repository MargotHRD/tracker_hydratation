<?php
// Modele/calcul.php — Fonctions métier pures (sans accès base de données ni HTML)
declare(strict_types=1);

/**
 * Calcule la cible quotidienne INDICATIVE d'hydratation (heuristique, pas un avis médical).
 *
 * Formule : 35 mL/kg + 500 mL par heure d'activité + 500 mL forfaitaires s'il fait chaud,
 * arrondie à la dizaine de mL.
 *
 * POURQUOI ISOLER CES FONCTIONS ?
 * Séparer la logique de calcul du contrôleur et de la vue facilite la maintenance
 * et permet de tester ces fonctions unitairement sans base de données ni navigateur.
 *
 * @param float $poids_kg          Poids de la personne en kilogrammes.
 * @param int   $minutes_activite  Durée d'activité physique du jour, en minutes.
 * @param bool  $chaud             True s'il fait chaud (forfait supplémentaire).
 * @return int Cible quotidienne indicative en millilitres.
 */
function objectif_eau_ml(float $poids_kg, int $minutes_activite, bool $chaud): int
{
    $base = 35 * $poids_kg;                        // heuristique : 35 mL par kg
    $activite = ($minutes_activite / 60) * 500;    // ~500 mL par heure d'effort (arbitraire)
    $chaleur = $chaud ? 500 : 0;                   // forfait chaleur (arbitraire)
    return (int) round($base + $activite + $chaleur, -1); // arrondi à 10 mL
}

/**
 * Calcule le pourcentage de l'objectif atteint, borné entre 0 et 100.
 *
 * Pourquoi borner : la jauge visuelle ne doit jamais dépasser 100 % de largeur,
 * même si l'utilisateur boit plus que la cible.
 * Pourquoi gérer l'objectif <= 0 : éviter une division par zéro (DivisionByZeroError en PHP 8).
 *
 * @param int $total_ml    Volume total bu, en millilitres.
 * @param int $objectif_ml Cible quotidienne, en millilitres.
 * @return int Pourcentage entier compris entre 0 et 100.
 */
function calculer_pourcentage(int $total_ml, int $objectif_ml): int
{
    if ($objectif_ml <= 0) {
        return 0; // objectif invalide : on évite la division par zéro
    }

    $pourcentage = (int) floor($total_ml / $objectif_ml * 100);

    return max(0, min(100, $pourcentage));
}

/**
 * Retourne le message d'encouragement correspondant au pourcentage atteint.
 *
 * Seuils : < 50 => « Continuez ! », 50 à 99 => « Presque là ! », >= 100 => « Objectif atteint ! ».
 *
 * @param int $pourcentage Pourcentage de l'objectif atteint.
 * @return string Message à afficher à l'utilisateur.
 */
function message_diagnostic(int $pourcentage): string
{
    if ($pourcentage >= 100) {
        return 'Objectif atteint !';
    }

    if ($pourcentage >= 50) {
        return 'Presque là !';
    }

    return 'Continuez !';
}
