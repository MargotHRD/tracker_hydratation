<?php
declare(strict_types=1);

/**
 * Point d'entrée unique de l'application « Objectif Eau » (routeur minimal).
 *
 * Lancement : php -S localhost:8000
 */

date_default_timezone_set('Europe/Paris'); // « le jour » doit suivre l'heure française

// Cookie de session durci : inaccessible au JavaScript (HttpOnly) et non envoyé
// lors des requêtes inter-sites (SameSite), ce qui complète la protection CSRF.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/Modele/calcul.php';
require_once __DIR__ . '/Modele/Database.php';
require_once __DIR__ . '/Modele/VerreModele.php';
require_once __DIR__ . '/Controleur/HydratationControleur.php';

try {
    $database = new Database();
    $verreModele = new VerreModele($database->getConnexion());
    $controleur = new HydratationControleur($verreModele);

    // Routage selon la méthode HTTP ; l'action « POST » précise est lue dans le contrôleur.
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'POST':
            $controleur->traiterPost(); // ne retourne jamais (redirection PRG)
            // no break : inatteignable
        case 'GET':
        case 'HEAD':
            $controleur->afficher();
            break;
        default:
            http_response_code(405);
            header('Allow: GET, POST');
            echo 'Méthode non autorisée.';
    }
} catch (Throwable $erreur) {
    error_log((string) $erreur);
    http_response_code(500);
    echo '<pre>' . htmlspecialchars($erreur->getMessage() . "\n\n" . $erreur->getFile() . ' ligne ' . $erreur->getLine()) . '</pre>';
}
