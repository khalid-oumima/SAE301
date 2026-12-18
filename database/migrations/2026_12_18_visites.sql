-- Visites enregistrées de façon anonyme (POST backend/api/visites.php).
-- Servent au bilan (V9), à la reprise par code (V11) et aux statistiques (A1, A6).
-- Sans risque si on le relance : les tables ne sont créées que si elles n'existent pas.

CREATE TABLE IF NOT EXISTS visite (
    id INT(11) NOT NULL AUTO_INCREMENT,
    code_sauvegarde VARCHAR(20) NOT NULL,
    parcours_id INT(11) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_visite_code (code_sauvegarde),
    KEY idx_visite_parcours (parcours_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS visite_etape (
    visite_id INT(11) NOT NULL,
    etape_id INT(11) NOT NULL,
    ordre INT(11) NOT NULL,
    PRIMARY KEY (visite_id, etape_id),
    KEY idx_visite_etape_etape (etape_id),
    CONSTRAINT fk_visite_etape_visite
        FOREIGN KEY (visite_id) REFERENCES visite(id) ON DELETE CASCADE,
    CONSTRAINT fk_visite_etape_etape
        FOREIGN KEY (etape_id) REFERENCES etape(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
