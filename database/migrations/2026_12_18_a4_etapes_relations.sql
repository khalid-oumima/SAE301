-- Migration A4 : textes débutant/expert et association plusieurs-à-plusieurs étape/œuvre.
-- À exécuter UNE SEULE FOIS sur la base SAE301 existante, après sauvegarde.

ALTER TABLE etape
    ADD COLUMN description_debutant TEXT NULL AFTER description,
    ADD COLUMN description_expert TEXT NULL AFTER description_debutant;

-- Reprendre les descriptions historiques dans le nouveau champ débutant.
UPDATE etape
SET description_debutant = description
WHERE description_debutant IS NULL AND description IS NOT NULL;

-- Une œuvre peut désormais être associée à plusieurs étapes.
CREATE TABLE IF NOT EXISTS etape_oeuvre (
    etape_id INT(11) NOT NULL,
    oeuvre_id INT(11) NOT NULL,
    PRIMARY KEY (etape_id, oeuvre_id),
    KEY idx_etape_oeuvre_oeuvre (oeuvre_id),
    CONSTRAINT fk_etape_oeuvre_etape
        FOREIGN KEY (etape_id) REFERENCES etape(id) ON DELETE CASCADE,
    CONSTRAINT fk_etape_oeuvre_oeuvre
        FOREIGN KEY (oeuvre_id) REFERENCES oeuvre(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migrer les associations historiques stockées dans oeuvre.etape_id.
INSERT IGNORE INTO etape_oeuvre (etape_id, oeuvre_id)
SELECT etape_id, id
FROM oeuvre;
