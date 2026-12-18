-- A2 (modération) : la table contribution n'avait ni clé primaire ni AUTO_INCREMENT.
-- Sans cela, les contributions enregistrées ont toutes l'identifiant 0 et on ne peut
-- pas en valider une seule. À exécuter une fois sur une base créée avec l'ancien schéma.

-- Numérote les contributions existantes (identifiants à 0 ou en double)
SET @n := 0;
UPDATE contribution SET id = (@n := @n + 1) ORDER BY created_at, pseudo;

ALTER TABLE contribution
  ADD PRIMARY KEY (id),
  ADD KEY idx_contribution_status (status),
  MODIFY id INT(11) NOT NULL AUTO_INCREMENT;
