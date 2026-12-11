<?php
declare(strict_types=1);

/**
 * Contrôleur principal de l'application « Objectif Eau » (Couche Contrôleur MVC).
 *
 * RÔLE DU CONTRÔLEUR :
 * - Orchestre les échanges entre les requêtes HTTP, le Modèle (VerreModele),
 *   les fonctions métier (calcul.php) et la Vue (Vue/accueil.php).
 * - Valide strictement toutes les entrées utilisateur côté serveur (les attributs HTML
 *   min/max/required peuvent être contournés dans l'inspecteur du navigateur).
 * - Protège les formulaires contre les attaques CSRF (jeton aléatoire + hash_equals).
 * - Applique le pattern PRG (Post-Redirect-Get) pour éviter la resoumission de formulaire au F5.
 *
 * La session doit déjà être démarrée (faite dans index.php).
 */
class HydratationControleur
{
    /** Volumes de verre acceptés (mL) : tout autre volume envoyé est refusé côté serveur. */
    private const VOLUMES_AUTORISES = [250, 500];

    private const POIDS_MIN = 20.0;
    private const POIDS_MAX = 300.0;
    private const ACTIVITE_MIN = 0;
    private const ACTIVITE_MAX = 600;

    /** Objectif personnalisé (mL) accepté : entre 0,5 L et 10 L. */
    private const OBJECTIF_PERSO_MIN_ML = 500;
    private const OBJECTIF_PERSO_MAX_ML = 10000;

    /**
     * Prépare la session : profil par défaut et jeton CSRF.
     *
     * @param VerreModele $verreModele Modèle d'accès aux verres (injection de dépendance).
     */
    public function __construct(private VerreModele $verreModele)
    {
        if (!isset($_SESSION['profil']) || !is_array($_SESSION['profil'])) {
            $_SESSION['profil'] = [
                'poids_kg' => 70.0,
                'minutes_activite' => 30,
                'chaud' => false,
                'objectif_perso_ml' => null, // null = cible calculée automatiquement
            ];
        }

        // Jeton CSRF imprévisible (random_bytes = générateur cryptographique), propre à la session.
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    /**
     * Action GET « afficher » : calcule les indicateurs puis inclut la vue.
     * Les variables locales ci-dessous sont celles que la vue utilise.
     *
     * @return void
     */
    public function afficher(): void
    {
        $profil = $_SESSION['profil'];
        $jour = date('Y-m-d');

        // Cible personnalisée (saisie par l'utilisateur) si elle existe, sinon cible calculée.
        $objectif_perso = $profil['objectif_perso_ml'] ?? null;
        $objectif_personnalise = is_int($objectif_perso);
        $objectif_ml = $objectif_personnalise
            ? $objectif_perso
            : objectif_eau_ml(
                (float) $profil['poids_kg'],
                (int) $profil['minutes_activite'],
                (bool) $profil['chaud']
            );
        $total_ml = $this->verreModele->obtenirTotalJour($jour);
        $pourcentage = calculer_pourcentage($total_ml, $objectif_ml);
        $message = message_diagnostic($pourcentage);
        $verres = $this->verreModele->listerVerresJour($jour);
        $csrf_token = $_SESSION['csrf_token'];

        // Message flash : lu une seule fois puis supprimé de la session.
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $volumes_autorises = self::VOLUMES_AUTORISES;

        require dirname(__DIR__) . '/Vue/accueil.php';
    }

    /**
     * Traite une requête POST : vérifie le CSRF, exécute l'action demandée,
     * puis redirige (pattern PRG). Cette méthode ne retourne jamais.
     *
     * @return never
     */
    public function traiterPost(): never
    {
        $this->verifierCsrf();

        $action = $_POST['action'] ?? '';
        $jour = date('Y-m-d');

        match ($action) {
            'maj_profil' => $this->majProfil(),
            'maj_objectif' => $this->majObjectif(),
            'objectif_auto' => $this->objectifAuto(),
            'ajouter_verre' => $this->ajouterVerre($jour),
            'retirer_verre' => $this->retirerVerre($jour),
            'reset_jour' => $this->resetJour($jour),
            default => $this->flash('erreur', 'Action inconnue.'),
        };

        $this->rediriger();
    }

    /**
     * Vérifie le jeton CSRF reçu. Répond HTTP 403 et arrête le script s'il est absent ou faux.
     *
     * Pourquoi : sans jeton, un site tiers pourrait faire soumettre un formulaire à l'insu de
     * l'utilisateur (Cross-Site Request Forgery). hash_equals() compare en temps constant,
     * ce qui empêche de deviner le jeton par mesure des temps de réponse (timing attack).
     *
     * @return void
     */
    private function verifierCsrf(): void
    {
        $recu = $_POST['csrf_token'] ?? null;

        if (!is_string($recu) || !hash_equals($_SESSION['csrf_token'], $recu)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Requête refusée (403) : jeton CSRF absent ou invalide.';
            exit;
        }
    }

    /**
     * Action « maj_profil » : valide strictement puis enregistre le profil en session.
     * Si une seule valeur est invalide, RIEN n'est enregistré.
     *
     * Pourquoi valider côté serveur : les attributs HTML (min/max) se contournent facilement ;
     * seule la validation serveur fait foi.
     *
     * @return void
     */
    private function majProfil(): void
    {
        $erreurs = [];

        // Tolère la virgule décimale française (« 70,5 »).
        $poidsBrut = $_POST['poids_kg'] ?? '';
        $poids = is_string($poidsBrut)
            ? filter_var(str_replace(',', '.', trim($poidsBrut)), FILTER_VALIDATE_FLOAT)
            : false;
        if ($poids === false || !is_finite($poids) || $poids < self::POIDS_MIN || $poids > self::POIDS_MAX) {
            $erreurs[] = 'Le poids doit être compris entre 20 et 300 kg.';
        }

        $minutesBrutes = $_POST['minutes_activite'] ?? '';
        $minutes = is_string($minutesBrutes) ? filter_var(trim($minutesBrutes), FILTER_VALIDATE_INT) : false;
        if ($minutes === false || $minutes < self::ACTIVITE_MIN || $minutes > self::ACTIVITE_MAX) {
            $erreurs[] = "La durée d'activité doit être comprise entre 0 et 600 minutes.";
        }

        // Case à cocher : présente => vrai, absente => faux.
        $chaud = isset($_POST['chaud']);

        if ($erreurs !== []) {
            $this->flash('erreur', implode(' ', $erreurs));
            return;
        }

        // L'objectif personnalisé a son propre formulaire (majObjectif) : on le conserve tel quel.
        $_SESSION['profil'] = [
            'poids_kg' => (float) $poids,
            'minutes_activite' => (int) $minutes,
            'chaud' => $chaud,
            'objectif_perso_ml' => $_SESSION['profil']['objectif_perso_ml'] ?? null,
        ];
        $this->flash('succes', 'Profil mis à jour.');
    }

    /**
     * Action « maj_objectif » : enregistre l'objectif personnalisé saisi en litres.
     * Un champ vide est refusé : pour revenir au calcul, il faut utiliser « objectif_auto ».
     *
     * @return void
     */
    private function majObjectif(): void
    {
        $objectifBrut = $_POST['objectif_litres'] ?? '';
        $litres = is_string($objectifBrut)
            ? filter_var(str_replace(',', '.', trim($objectifBrut)), FILTER_VALIDATE_FLOAT)
            : false;
        $ml = $litres === false ? false : (int) round($litres * 1000);

        if ($ml === false || $ml < self::OBJECTIF_PERSO_MIN_ML || $ml > self::OBJECTIF_PERSO_MAX_ML) {
            $this->flash('erreur', "L'objectif personnalisé doit être compris entre 0,5 et 10 litres.");
            return;
        }

        $_SESSION['profil']['objectif_perso_ml'] = $ml;
        $this->flash('succes', 'Objectif personnalisé enregistré.');
    }

    /**
     * Action « objectif_auto » : supprime l'objectif personnalisé et revient au calcul automatique.
     *
     * @return void
     */
    private function objectifAuto(): void
    {
        $_SESSION['profil']['objectif_perso_ml'] = null;
        $this->flash('succes', 'Cible remise en calcul automatique.');
    }

    /**
     * Action « ajouter_verre » : n'accepte que les volumes de la liste blanche.
     *
     * @param string $jour Jour courant « YYYY-MM-DD ».
     * @return void
     */
    private function ajouterVerre(string $jour): void
    {
        $brut = $_POST['volume_ml'] ?? '';
        $volume = is_string($brut) ? filter_var(trim($brut), FILTER_VALIDATE_INT) : false;

        if ($volume === false || !in_array($volume, self::VOLUMES_AUTORISES, true)) {
            $this->flash('erreur', 'Volume non autorisé : choisissez 250 mL ou 500 mL.');
            return;
        }

        $this->verreModele->ajouterVerre($jour, $volume);
        $this->flash('succes', sprintf('%d mL ajoutés.', $volume));
    }

    /**
     * Action « retirer_verre » : retire le dernier verre du jour.
     *
     * @param string $jour Jour courant « YYYY-MM-DD ».
     * @return void
     */
    private function retirerVerre(string $jour): void
    {
        $this->verreModele->supprimerDernierVerreDuJour($jour);
        $this->flash('succes', 'Dernier verre annulé.');
    }

    /**
     * Action « reset_jour » : remet la journée à zéro.
     *
     * @param string $jour Jour courant « YYYY-MM-DD ».
     * @return void
     */
    private function resetJour(string $jour): void
    {
        $this->verreModele->reinitialiserJour($jour);
        $this->flash('succes', 'Journée réinitialisée.');
    }

    /**
     * Stocke un message flash en session (affiché une fois après la redirection).
     *
     * @param string $type    « succes » ou « erreur ».
     * @param string $message Texte à afficher.
     * @return void
     */
    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /**
     * Redirige vers la page d'accueil (pattern PRG : Post/Redirect/Get).
     *
     * Pourquoi : après un POST, le navigateur affiche le résultat d'un GET.
     * Un rafraîchissement (F5) rejoue donc ce GET et non le POST,
     * ce qui évite d'ajouter un verre en double.
     *
     * @return never
     */
    private function rediriger(): never
    {
        header('Location: index.php');
        exit;
    }
}
