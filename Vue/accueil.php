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
 * @var bool                                  $objectif_personnalise (true si l'utilisateur a fixé sa cible)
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
$objectif_perso_valeur = $objectif_personnalise
    ? number_format($objectif_ml / 1000, 2, ',', '')
    : '';
?>
<!DOCTYPE html>
<html lang="fr" data-theme="clair">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Objectif Eau — Tracker d'hydratation</title>
    <link rel="stylesheet" href="public/style.css?v=<?= filemtime(__DIR__ . '/../public/style.css') ?>">
    <script>
    /* Thème appliqué avant l'affichage (évite un flash clair en mode sombre).
     * Choix mémorisé dans le navigateur, sinon suit le réglage du système. */
    (function () {
        var theme = null;
        try { theme = localStorage.getItem('theme'); } catch (e) { /* stockage indisponible */ }
        if (theme !== 'sombre' && theme !== 'clair') {
            theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'sombre' : 'clair';
        }
        document.documentElement.setAttribute('data-theme', theme);
    })();
    </script>
</head>
<body>
<button type="button" class="bouton-theme" id="bouton-theme">
    <svg class="icone-soleil" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
        <circle cx="12" cy="12" r="4.5" fill="currentColor"/>
        <path d="M12 2.5v2.5M12 19v2.5M2.5 12H5M19 12h2.5M5.3 5.3l1.8 1.8M16.9 16.9l1.8 1.8M5.3 18.7l1.8-1.8M16.9 7.1l1.8-1.8"/>
    </svg>
    <svg class="icone-lune" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
        <path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7z"/>
    </svg>
</button>
<main class="conteneur">
    <header class="entete">
        <h1 class="titre-logo">
            <svg class="logo" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                <path d="M12 8 H36 L33 42 H15 Z" fill="#ffffff" stroke="#c94f78" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M13.9 20 H34.1 L33 42 H15 Z" fill="#ffc09f"/>
                <path d="M13.9 20 Q18 17 24 20 T34.1 20" fill="none" stroke="#f7b6cc" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span>Mon Hydratation</span>
        </h1>
        <p class="sous-titre">Tracker d'eau quotidien</p>
    </header>

    <?php if ($flash !== null) : ?>
        <div class="flash flash-<?= echapper($flash['type']) ?>" role="status" id="notification">
            <span><?= echapper($flash['message']) ?></span>
            <button type="button" class="flash-fermer" aria-label="Fermer le message"
                    onclick="this.parentElement.remove()">×</button>
        </div>
    <?php endif; ?>

    <section class="carte" aria-labelledby="titre-cible">
        <h2 id="titre-cible">Cible quotidienne indicative</h2>
        <div class="cible-entete">
            <p class="cible">
                <strong><?= echapper($objectif_litres) ?> L</strong>
                <span>(<?= echapper($objectif_ml) ?> mL)</span>
            </p>

        </div>
        <div class="cible-mention-ligne">
            <p class="mention">
                <?php if ($objectif_personnalise) : ?>
                    Objectif personnalisé.
                <?php else : ?>
                    Estimation heuristique (35 mL/kg + activité + chaleur), à titre indicatif.
                    Ce n'est pas un avis médical.
                <?php endif; ?>
            </p>

            <?php if ($objectif_personnalise) : ?>
                <form method="post" action="index.php" class="cible-reset">
                    <input type="hidden" name="csrf_token" value="<?= echapper($csrf_token) ?>">
                    <input type="hidden" name="action" value="objectif_auto">
                    <button type="submit" class="bouton bouton-secondaire">Calcul automatique</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="cible-perso">
            <div class="cible-perso-entete">
                <label for="objectif_litres">Objectif personnalisé (entre 0,5 et 10 L)</label>
            </div>

        <form method="post" action="index.php" class="cible-perso-form">
            <input type="hidden" name="csrf_token" value="<?= echapper($csrf_token) ?>">
            <input type="hidden" name="action" value="maj_objectif">
            <div class="cible-perso-ligne">
                <input type="text" inputmode="decimal" id="objectif_litres" name="objectif_litres"
                       placeholder="<?= $objectif_personnalise ? '' : 'ex. 2,5' ?>" value="">
                <button type="submit" class="bouton bouton-secondaire">Valider</button>
            </div>
        </form>
        </div>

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
    <footer class="pied">
        Projet PPE « Objectif Eau » — PHP / SQLite, architecture MVC.
    </footer>
</main>
<?php if ($pourcentage >= 100) : ?>
<canvas class="confettis" id="confettis" aria-hidden="true"></canvas>
<script>
/* Confettis affichés quand l'objectif est atteint (JavaScript natif, sans bibliothèque).
 * Désactivés si l'utilisateur préfère réduire les animations. */
(function () {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    var canvas = document.getElementById('confettis');
    var ctx = canvas.getContext('2d');
    var couleurs = ['#f7b6cc', '#ffc09f', '#fde3ec', '#ffe0b2', '#f8c8dc', '#ffd1b3'];
    var duree = 5000;
    var morceaux = [];
    var debut = null;

    function redimensionner() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }

    function creer(i) {
        return {
            x: Math.random() * canvas.width,
            y: -20 - Math.random() * canvas.height * 0.4,
            taille: 7 + Math.random() * 6,
            couleur: couleurs[i % couleurs.length],
            vitesseY: 2 + Math.random() * 3,
            vitesseX: -1 + Math.random() * 2,
            rotation: Math.random() * Math.PI,
            vitesseRotation: -0.15 + Math.random() * 0.3
        };
    }

    function animer(t) {
        if (debut === null) {
            debut = t;
        }
        var ecoule = t - debut;
        var opacite = ecoule > duree - 800 ? Math.max(0, (duree - ecoule) / 800) : 1;

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.globalAlpha = opacite;
        morceaux.forEach(function (m) {
            m.y += m.vitesseY;
            m.x += m.vitesseX;
            m.rotation += m.vitesseRotation;
            ctx.save();
            ctx.translate(m.x, m.y);
            ctx.rotate(m.rotation);
            ctx.fillStyle = m.couleur;
            ctx.fillRect(-m.taille / 2, -m.taille / 4, m.taille, m.taille / 2);
            ctx.restore();
        });

        if (ecoule < duree) {
            requestAnimationFrame(animer);
        } else {
            canvas.remove();
        }
    }

    redimensionner();
    window.addEventListener('resize', redimensionner);
    for (var i = 0; i < 150; i++) {
        morceaux.push(creer(i));
    }
    requestAnimationFrame(animer);
})();
</script>
<?php endif; ?>
<script>
/* Bascule clair / sombre : mémorise le choix et met à jour le libellé accessible du bouton. */
(function () {
    var bouton = document.getElementById('bouton-theme');

    function majLibelle() {
        var sombre = document.documentElement.getAttribute('data-theme') === 'sombre';
        bouton.setAttribute('aria-label', sombre ? 'Passer en mode clair' : 'Passer en mode sombre');
        bouton.setAttribute('title', bouton.getAttribute('aria-label'));
    }

    bouton.addEventListener('click', function () {
        var suivant = document.documentElement.getAttribute('data-theme') === 'sombre' ? 'clair' : 'sombre';
        document.documentElement.setAttribute('data-theme', suivant);
        try { localStorage.setItem('theme', suivant); } catch (e) { /* stockage indisponible */ }
        majLibelle();
    });

    majLibelle();
})();
</script>
</body>
</html>
