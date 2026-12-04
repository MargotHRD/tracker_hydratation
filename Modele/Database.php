<?php
declare(strict_types=1);

/**
 * Connexion à la base MySQL / MariaDB (XAMPP) via PDO, et création du schéma.
 *
 * Responsabilités : ouvrir la connexion, configurer PDO, puis rejouer database/schema.sql
 * (base + table, idempotent) pour que l'application fonctionne dès le premier lancement.
 *
 * Paramètres lus dans les variables d'environnement (valeurs par défaut = XAMPP local) :
 * DB_HOST, DB_PORT, DB_USER, DB_PASS.
 */
class Database
{
    /** @var PDO Connexion active. */
    private PDO $pdo;

    /**
     * Ouvre la connexion puis crée la base et la table si elles n'existent pas.
     *
     * @throws RuntimeException Si le fichier de schéma est introuvable.
     * @throws PDOException     Si le serveur MySQL est injoignable ou si les identifiants sont refusés.
     */
    public function __construct()
    {
        $hote = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $utilisateur = getenv('DB_USER') ?: 'root';
        $motDePasse = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '';

        // Pas de nom de base dans le DSN : le schéma le crée puis le sélectionne (USE).
        $this->pdo = new PDO(
            "mysql:host={$hote};port={$port};charset=utf8mb4",
            $utilisateur,
            $motDePasse,
            [
                // Exceptions plutôt que des erreurs silencieuses : une requête qui échoue ne passe pas inaperçue.
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Vraies requêtes préparées côté serveur MySQL (et non émulées par PHP) :
                // la séparation requête / données est alors garantie par le moteur.
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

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
     * Exécute database/schema.sql : création de la base et de la table, sans duplication du SQL en PHP.
     *
     * @return void
     * @throws RuntimeException Si le fichier schema.sql est introuvable.
     */
    private function creerSchema(): void
    {
        $chemin = dirname(__DIR__) . '/database/schema.sql';
        $sql = file_get_contents($chemin);

        if ($sql === false) {
            throw new RuntimeException('Fichier de schéma introuvable : ' . $chemin);
        }

        $this->pdo->exec($sql);
    }
}
