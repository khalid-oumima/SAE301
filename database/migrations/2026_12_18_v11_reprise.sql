-- V11 : reprendre une visite avec son code.
-- La visite garde aussi le niveau, la saison et l'étape où le visiteur s'est arrêté.
-- À importer une seule fois sur une base qui a déjà la table visite (l'installation de l'admin le fait seule).

ALTER TABLE visite
    ADD COLUMN niveau VARCHAR(20) NULL AFTER parcours_id,
    ADD COLUMN saison VARCHAR(20) NULL AFTER niveau,
    ADD COLUMN etape_courante_id INT(11) NULL AFTER saison;
