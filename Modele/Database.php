<?php
declare(strict_types=1);

/**
 * Gestion de la connexion PDO vers une base SQLite locale.
 * Crée automatiquement le dossier data/, le fichier .db et la table verre.
 */
class Database
{
    private PDO $pdo;

    public function __construct(?string $cheminFichier = null)
    {
        // Par défaut : tracker_hydratation-main/data/hydratation.db
        $chemin = $cheminFichier ?? dirname(__DIR__) . '/data/hydratation.db';
        $dossier = dirname($chemin);

        // Crée le dossier data/ automatiquement s'il n'existe pas encore
        if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            throw new RuntimeException("Impossible de créer le dossier : {$dossier}");
        }

        $this->pdo = new PDO('sqlite:' . $chemin, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $this->initialiserSchema();
    }

    public function getConnexion(): PDO
    {
        return $this->pdo;
    }

    private function initialiserSchema(): void
    {
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS verre (
                id        INTEGER PRIMARY KEY AUTOINCREMENT,
                jour      TEXT    NOT NULL,
                volume_ml INTEGER NOT NULL,
                cree_le   TEXT    NOT NULL DEFAULT (datetime('now'))
            );
            CREATE INDEX IF NOT EXISTS idx_verre_jour ON verre (jour);
        SQL;

        $this->pdo->exec($sql);
    }
}