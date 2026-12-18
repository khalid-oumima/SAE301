-- Compte administrateur unique de l'espace admin.
-- À exécuter une seule fois sur la base sae301.
CREATE TABLE IF NOT EXISTS administrateur (
    id TINYINT UNSIGNED NOT NULL DEFAULT 1,
    username VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_administrateur_username (username),
    CONSTRAINT chk_administrateur_unique CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
