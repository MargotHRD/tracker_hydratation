<?php
declare(strict_types=1);

/**
 * Point d'entrée unique de l'application « Objectif Eau » (Front Controller / routeur minimal).
 *
 * ARCHITECTURE MVC :
 * Toutes les requêtes HTTP (GET, POST) passent par ce fichier unique qui :
 *   1. Initialise l'environnement (fuseau horaire, session sécurisée).
 *   2. Charge les dépendances (Modèles + Contrôleur).
 *   3. Instancie la connexion à la base (Database) et l'injecte dans le modèle puis le contrôleur.
 *   4. Oriente la requête vers la bonne méthode du contrôleur selon la méthode HTTP.
 *
 * Lancement en local : php -S localhost:8000 (ou via XAMPP / Apache).
 */

// Fuseau horaire français pour que la notion de « jour » (date('Y-m-d')) corresponde à l'heure locale.
date_default_timezone_set('Europe/Paris');

// SÉCURITÉ, RESSOURCES SERVEUR, GREEN IT & RGPD (Gestion de session) :
// - httponly : empêche JavaScript (document.cookie) de lire l'identifiant de session (protection XSS).
// - samesite=Lax : bloque l'envoi du cookie sur les requêtes inter-sites (renforce la protection CSRF).
// - Durée de session (24h max recommandée en soutenance BTS SIO) :
//     1. Sécurité : limite le risque sur un poste partagé et réduit la fenêtre de vol de cookie (session hijacking).
//     2. Ressources serveur : évite l'accumulation de milliers de fichiers de session inutiles (garbage collector).
//     3. Green IT (sobriété numérique) : évite le stockage superflu de données « mortes » sur le serveur.
//     4. RGPD (minimisation des données) : garantit la suppression automatique des données personnelles (poids).
// Durée de vie de la session : 24 h (86 400 s), renouvelée à chaque visite.
ini_set('session.gc_maxlifetime', '86400');
session_set_cookie_params([
    'lifetime' => 86400,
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
