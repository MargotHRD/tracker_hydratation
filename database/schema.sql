-- ============================================================================
-- Objectif Eau : schéma de la base MySQL / MariaDB (XAMPP)
--
-- Import manuel possible dans phpMyAdmin (onglet « Importer »).
-- Le script est aussi rejoué automatiquement par Modele/Database.php.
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
