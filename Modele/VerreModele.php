<?php
declare(strict_types=1);

/**
 * Accès aux données de la table « verre » (Couche Modèle — Pattern DAO / Repository).
 *
 * SÉCURITÉ (Injection SQL) :
 * Toutes les requêtes sont PRÉPARÉES (prepare + execute avec paramètres nommés :jour, :volume_ml).
 * Les valeurs ne sont jamais concaténées dans le SQL : le SGBD sépare strictement
 * la structure de la requête des données, ce qui bloque toute injection SQL.
 *
 * ARCHITECTURE :
 * Ce modèle ne connaît ni $_POST, ni $_SESSION, ni le HTML. Il ne fait que lire
 * et écrire en base de données.
 */
class VerreModele
{
    /**
     * @param PDO $pdo Connexion injectée (injection de dépendance : le modèle ne crée pas sa connexion,
     *                 ce qui le rend testable et découplé de Database).
     */
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Enregistre un verre bu.
     *
     * @param string $jour      Jour au format « YYYY-MM-DD ».
     * @param int    $volume_ml Volume du verre en millilitres.
     * @return void
     */
    public function ajouterVerre(string $jour, int $volume_ml): void
    {
        $requete = $this->pdo->prepare(
            'INSERT INTO verre (jour, volume_ml) VALUES (:jour, :volume_ml)'
        );
        $requete->execute([
            ':jour' => $jour,
            ':volume_ml' => $volume_ml,
        ]);
    }

    /**
     * Supprime le dernier verre ajouté pour ce jour (correction d'une erreur de clic).
     * Ne fait rien s'il n'y a aucun verre ce jour-là.
     *
     * @param string $jour Jour au format « YYYY-MM-DD ».
     * @return void
     */
    public function supprimerDernierVerreDuJour(string $jour): void
    {
        // SQLite n'accepte pas ORDER BY + LIMIT dans un DELETE (syntaxe réservée à MySQL) :
        // on cible donc l'id du dernier verre via une sous-requête.
        $requete = $this->pdo->prepare(
            'DELETE FROM verre WHERE id = (
                SELECT id FROM verre WHERE jour = :jour ORDER BY id DESC LIMIT 1
             )'
        );
        $requete->execute([':jour' => $jour]);
    }

    /**
     * Supprime tous les verres du jour.
     *
     * @param string $jour Jour au format « YYYY-MM-DD ».
     * @return void
     */
    public function reinitialiserJour(string $jour): void
    {
        $requete = $this->pdo->prepare('DELETE FROM verre WHERE jour = :jour');
        $requete->execute([':jour' => $jour]);
    }

    /**
     * Calcule le volume total bu pour ce jour.
     *
     * @param string $jour Jour au format « YYYY-MM-DD ».
     * @return int Total en millilitres (0 s'il n'y a aucun verre, grâce à COALESCE).
     */
    public function obtenirTotalJour(string $jour): int
    {
        $requete = $this->pdo->prepare(
            'SELECT COALESCE(SUM(volume_ml), 0) FROM verre WHERE jour = :jour'
        );
        $requete->execute([':jour' => $jour]);

        return (int) $requete->fetchColumn();
    }

    /**
     * Liste les verres du jour, du plus ancien au plus récent.
     *
     * @param string $jour Jour au format « YYYY-MM-DD ».
     * @return array<int, array{id: int|string, volume_ml: int|string, cree_le: string}>
     *         Une ligne par verre (tableau associatif).
     */
    public function listerVerresJour(string $jour): array
    {
        $requete = $this->pdo->prepare(
            'SELECT id, volume_ml, cree_le FROM verre WHERE jour = :jour ORDER BY id ASC'
        );
        $requete->execute([':jour' => $jour]);

        return $requete->fetchAll();
    }
}
