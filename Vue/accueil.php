<?php
declare(strict_types=1);

/**
 * Vue d'accueil (Couche Vue MVC — uniquement de l'affichage HTML + PHP minimal).
 *
 * SÉCURITÉ (Protection XSS - Cross-Site Scripting) :
 * Toute donnée dynamique affichée dans le HTML passe par echapper() (htmlspecialchars).
 *
 * ACCESSIBILITÉ (RGAA / ARIA) :
 * Utilisation de balises sémantiques (<main>, <header>, <section>, <footer>) et
 * d'attributs ARIA (role="progressbar", aria-valuenow, role="status") pour les lecteurs d'écran.
 *
 * Aucune requête SQL ici : les données arrivent déjà prêtes depuis le contrôleur.
 *
 * Variables fournies par HydratationControleur::afficher() :
 * @var array<string, mixed>                  $profil
 * @var int                                   $objectif_ml
 * @var int                                   $total_ml
 * @var int                                   $pourcentage
 * @var string                                $message
 * @var array<int, array<string, mixed>>      $verres
 * @var string                                $csrf_token
 * @var array{type: string, message: string}|null $flash
 * @var array<int, int>                       $volumes_autorises
 */

if (!function_exists('echapper')) {
    /**
     * Échappe une valeur avant affichage HTML.
     *
     * Pourquoi : htmlspecialchars neutralise <, >, &, " et ' ; une valeur contenant du code HTML/JS
     * est alors affichée comme du texte au lieu d'être exécutée (protection contre le XSS).
     *
     * @param mixed $valeur Valeur à afficher.
     * @return string Texte sûr pour l'HTML.
     */
    function echapper(mixed $valeur): string
    {
        return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
    }
}

$objectif_litres = number_format($objectif_ml / 1000, 2, ',', ' ');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Objectif Eau — Tracker d'hydratation</title>
    <link rel="stylesheet" href="public/style.css?v=<?= filemtime(__DIR__ . '/../public/style.css') ?>">
</head>
<body>
<main class="conteneur">
    <header class="entete">
        <h1>💧 Objectif Eau</h1>
        <p class="sous-titre">Suivez votre hydratation du jour</p>
    </header>

    <?php if ($flash !== null) : ?>
        <p class="flash flash-<?= echapper($flash['type']) ?>" role="status">
            <?= echapper($flash['message']) ?>
        </p>
    <?php endif; ?>

    <section class="carte" aria-labelledby="titre-cible">
        <h2 id="titre-cible">Cible quotidienne indicative</h2>
        <p class="cible">
            <strong><?= echapper($objectif_ml) ?> mL</strong>
            <span>(soit <?= echapper($objectif_litres) ?> L)</span>
        </p>
        <p class="mention">
            Estimation heuristique (35 mL/kg + activité + chaleur), à titre indicatif.
            Ce n'est pas un avis médical.
        </p>
    </section>

    <section class="carte" aria-labelledby="titre-progression">
        <h2 id="titre-progression">Progression du jour</h2>

        <div class="jauge"
             role="progressbar"
             aria-valuemin="0"
             aria-valuemax="100"
             aria-valuenow="<?= echapper($pourcentage) ?>"
             aria-label="Progression vers l'objectif d'hydratation">
            <div class="jauge-remplissage" style="width: <?= echapper($pourcentage) ?>%"></div>
        </div>

        <p class="compteur">
            <?= echapper($total_ml) ?> mL / <?= echapper($objectif_ml) ?> mL — <?= echapper($pourcentage) ?> %
        </p>
        <p class="message"><?= echapper($message) ?></p>

        <div class="actions">
            <?php foreach ($volumes_autorises as $volume) : ?>
                <form method="post" action="index.php">
                    <input type="hidden" name="csrf_token" value="<?= echapper($csrf_token) ?>">
                    <input type="hidden" name="action" value="ajouter_verre">
                    <input type="hidden" name="volume_ml" value="<?= echapper($volume) ?>">
                    <button type="submit" class="bouton bouton-principal">
                        <?= $volume === 250
                            ? '+ 1 verre (250 mL)'
                            : '+ 1 gourde (' . echapper($volume) . ' mL)' ?>
                    </button>
                </form>
            <?php endforeach; ?>

            <form method="post" action="index.php">
                <input type="hidden" name="csrf_token" value="<?= echapper($csrf_token) ?>">
                <input type="hidden" name="action" value="retirer_verre">
                <button type="submit" class="bouton bouton-secondaire">- Annuler dernier verre</button>
            </form>

            <form method="post" action="index.php"
                  onsubmit="return confirm('Remettre la journée à zéro ?');">
                <input type="hidden" name="csrf_token" value="<?= echapper($csrf_token) ?>">
                <input type="hidden" name="action" value="reset_jour">
                <button type="submit" class="bouton bouton-danger">Réinitialiser la journée</button>
            </form>
        </div>

        <?php if ($verres !== []) : ?>
            <h3 class="sous-titre-liste">Verres du jour (<?= echapper(count($verres)) ?>)</h3>
            <ul class="liste-verres">
                <?php foreach ($verres as $verre) : ?>
                    <li><?= echapper($verre['volume_ml']) ?> mL</li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="carte" aria-labelledby="titre-profil">
        <h2 id="titre-profil">Mon profil</h2>
        <form method="post" action="index.php" class="formulaire">
            <input type="hidden" name="csrf_token" value="<?= echapper($csrf_token) ?>">
            <input type="hidden" name="action" value="maj_profil">

            <label for="poids_kg">Poids (kg)</label>
            <input type="number" id="poids_kg" name="poids_kg" min="20" max="300" step="0.1" required
                   value="<?= echapper($profil['poids_kg']) ?>">

            <label for="minutes_activite">Activité physique du jour (minutes)</label>
            <input type="number" id="minutes_activite" name="minutes_activite" min="0" max="600" step="1" required
                   value="<?= echapper($profil['minutes_activite']) ?>">

            <label class="case" for="chaud">
                <input type="checkbox" id="chaud" name="chaud" value="1"
                       <?= $profil['chaud'] ? 'checked' : '' ?>>
                Il fait chaud aujourd'hui
            </label>

            <button type="submit" class="bouton bouton-principal">Enregistrer le profil</button>
        </form>
    </section>

    <footer class="pied">
        Projet PPE « Objectif Eau » — PHP / SQLite, architecture MVC.
    </footer>
</main>
</body>
</html>
