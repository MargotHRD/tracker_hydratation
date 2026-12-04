<?php
declare(strict_types=1);

/**
 * Connexion à la base SQLite via PDO.
 *
 * Responsabilités : créer le dossier data/ si besoin, ouvrir la connexion,
 * configurer PDO et créer le schéma au premier lancement.
 */
class Database
{
    /** @var PDO Connexion active. */
    private PDO $pdo;

    /**
     * Ouvre (et initialise si nécessaire) la base de données.
     *
     * @param string|null $cheminFichier Chemin du fichier SQLite ; par défaut data/hydratation.db
     *                                   à la racine du projet.
     * @throws RuntimeException Si le dossier data/ ne peut pas être créé.
     * @throws PDOException     Si la connexion ou la création du schéma échoue.
     */
    public function __construct(?string $cheminFichier = null)
    {
        $cheminFichier ??= dirname(__DIR__) . '/data/hydratation.db';
        $dossier = dirname($cheminFichier);

        // Création automatique du dossier ; le 2e is_dir() couvre une création concurrente.
        if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            throw new RuntimeException('Impossible de créer le dossier de données.');
        }

        $this->pdo = new PDO('sqlite:' . $cheminFichier, null, null, [
            // Exceptions plutôt que des erreurs silencieuses : une requête qui échoue ne passe pas inaperçue.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $this->creerSchema();
    }

    /**
     * Retourne la connexion PDO, à injecter dans les modèles.
     *
     * @return PDO
     */
    public function getConnexion(): PDO
    {
        return $this->pdo;
    }

    /**
     * Crée la table « verre » si elle n'existe pas encore (idempotent grâce à IF NOT EXISTS).
     *
     * @return void
     */
    private function creerSchema(): void
    {
        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS verre (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                jour TEXT NOT NULL,                 -- format 'YYYY-MM-DD'
                volume_ml INTEGER NOT NULL,
                cree_le TEXT NOT NULL DEFAULT (datetime('now'))
            )"
        );
    }
}
