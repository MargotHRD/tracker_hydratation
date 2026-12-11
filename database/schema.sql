-- ============================================================================
-- Objectif Eau : schéma de référence MySQL / MariaDB (XAMPP)
--
-- NOTE ARCHITECTURE :
-- L'application utilise actuellement SQLite (via Modele/Database.php) pour sa
-- simplicité de déploiement et sa sobriété (Green IT). Ce fichier SQL sert de
-- schéma de référence pour une éventuelle migration vers MySQL/MariaDB
-- (import manuel possible dans phpMyAdmin, onglet « Importer »).
-- Il est idempotent : IF NOT EXISTS permet de le relancer sans erreur.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS objectif_eau
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE objectif_eau;

-- Un enregistrement = un verre bu (ou une gourde) à une date donnée.
CREATE TABLE IF NOT EXISTS verre (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    jour       DATE         NOT NULL,                    -- jour de consommation (YYYY-MM-DD)
    volume_ml  INT UNSIGNED NOT NULL,                     -- volume en millilitres
    cree_le    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_verre_jour (jour)                           -- accélère les requêtes « par jour »
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;
