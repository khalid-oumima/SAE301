-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 15 déc. 2026 à 22:24
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `sae301`
--

-- --------------------------------------------------------

--
-- Structure de la table `contribution`
--

CREATE TABLE `contribution` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `lieu_id` int(11) NOT NULL,
  `etape_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `status` varchar(30) DEFAULT 'en_attente',
  `created_at` datetime DEFAULT current_timestamp()
) ;

--
-- Déchargement des données de la table `contribution`
--

INSERT INTO `contribution` (`id`, `user_id`, `lieu_id`, `etape_id`, `title`, `content`, `type`, `status`, `created_at`) VALUES
(1, 1, 3, 8, 'Mon observation des Nymphéas', 'Le bassin offre de magnifiques reflets.', 'commentaire', 'approuvee', '2026-12-15 22:22:12'),
(2, 1, 2, 5, 'Information sur les fleurs', 'Les fleurs apportent de nombreuses couleurs au jardin.', 'information', 'en_attente', '2026-12-15 22:22:12'),
(3, 1, 1, 2, 'Mon avis sur le salon', 'Une pièce intéressante pour découvrir la vie de Monet.', 'commentaire', 'en_attente', '2026-12-15 22:22:12');

-- --------------------------------------------------------

--
-- Structure de la table `etape`
--

CREATE TABLE `etape` (
  `id` int(11) NOT NULL,
  `lieu_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `ordre` int(11) NOT NULL,
  `position_x` float NOT NULL DEFAULT 0,
  `position_y` float NOT NULL DEFAULT 0,
  `position_z` float NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `etape`
--

INSERT INTO `etape` (`id`, `lieu_id`, `name`, `description`, `ordre`, `position_x`, `position_y`, `position_z`) VALUES
(1, 1, 'Entrée de la maison', 'Découvrez l\'entrée de la maison.', 1, 0, 0, 0),
(2, 1, 'Salon', 'Explorez le salon de Claude Monet.', 2, 2, 0, 0),
(3, 1, 'Cuisine', 'Découvrez la cuisine de la maison.', 3, 4, 0, 0),
(4, 2, 'Allée principale', 'Promenez-vous dans le jardin fleuri.', 1, 0, 0, 0),
(5, 2, 'Massifs de fleurs', 'Observez les différents massifs.', 2, 2, 0, 0),
(6, 2, 'Arche végétale', 'Découvrez les arches couvertes de végétation.', 3, 4, 0, 0),
(7, 3, 'Pont japonais', 'Découvrez le célèbre pont japonais.', 1, 0, 0, 0),
(8, 3, 'Bassin aux nymphéas', 'Observez le bassin des nymphéas.', 2, 2, 0, 0),
(9, 3, 'Bord du bassin', 'Admirez les plantes autour du bassin.', 3, 4, 0, 0);

-- --------------------------------------------------------

--
-- Structure de la table `lieu`
--

CREATE TABLE `lieu` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `model_3d` varchar(255) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `lieu`
--

INSERT INTO `lieu` (`id`, `name`, `description`, `location`, `model_3d`, `image_url`) VALUES
(1, 'La maison de Claude Monet', 'Découvrez la maison où Claude Monet a vécu.', 'Giverny, France', 'models/maison.glb', 'images/maison.jpg'),
(2, 'Le Clos normand', 'Explorez le jardin fleuri de Claude Monet.', 'Giverny, France', 'models/clos_normand.glb', 'images/clos_normand.jpg'),
(3, 'Le jardin d\'eau', 'Découvrez le célèbre jardin avec son bassin et son pont.', 'Giverny, France', 'models/jardin_eau.glb', 'images/jardin_eau.jpg');

-- --------------------------------------------------------

--
-- Structure de la table `oeuvre`
--

CREATE TABLE `oeuvre` (
  `id` int(11) NOT NULL,
  `lieu_id` int(11) NOT NULL,
  `etape_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `artist` varchar(150) DEFAULT NULL,
  `year_created` int(11) DEFAULT NULL,
  `description_debutant` text DEFAULT NULL,
  `description_expert` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `oeuvre`
--

INSERT INTO `oeuvre` (`id`, `lieu_id`, `etape_id`, `title`, `artist`, `year_created`, `description_debutant`, `description_expert`, `image_url`) VALUES
(1, 3, 8, 'Les Nymphéas', 'Claude Monet', 1916, 'Une série de peintures représentant des nénuphars.', 'Cette série explore les variations de lumière et les reflets sur le bassin.', 'images/nympheas.jpg'),
(2, 2, 5, 'Le jardin de Giverny', 'Claude Monet', 1900, 'Monet s\'inspire de son jardin pour peindre.', 'Le jardin constitue un motif central de ses recherches sur la couleur et la lumière.', 'images/jardin_giverny.jpg'),
(3, 3, 7, 'Le pont japonais', 'Claude Monet', 1899, 'Monet a peint son célèbre pont japonais.', 'Le pont et son environnement végétal deviennent des motifs récurrents dans son œuvre.', 'images/pont_japonais.jpg');

-- --------------------------------------------------------

--
-- Structure de la table `parcours`
--

CREATE TABLE `parcours` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `difficulty` varchar(50) DEFAULT NULL,
  `estimated_duration` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `parcours`
--

INSERT INTO `parcours` (`id`, `name`, `description`, `difficulty`, `estimated_duration`, `is_active`) VALUES
(1, 'Découverte de Giverny', 'Une visite rapide des lieux principaux.', 'facile', 15, 1),
(2, 'Visite complète', 'Une exploration de toutes les étapes.', 'intermédiaire', 40, 1),
(3, 'Sur les traces des Nymphéas', 'Un parcours consacré au jardin d\'eau.', 'facile', 20, 1);

-- --------------------------------------------------------

--
-- Structure de la table `parcours_etape`
--

CREATE TABLE `parcours_etape` (
  `parcours_id` int(11) NOT NULL,
  `etape_id` int(11) NOT NULL,
  `ordre` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `parcours_etape`
--

INSERT INTO `parcours_etape` (`parcours_id`, `etape_id`, `ordre`) VALUES
(1, 1, 1),
(1, 4, 2),
(1, 7, 3),
(1, 8, 4),
(2, 1, 1),
(2, 2, 2),
(2, 3, 3),
(2, 4, 4),
(2, 5, 5),
(2, 6, 6),
(2, 7, 7),
(2, 8, 8),
(2, 9, 9),
(3, 7, 1),
(3, 8, 2),
(3, 9, 3);

-- --------------------------------------------------------

--
-- Structure de la table `question`
--

CREATE TABLE `question` (
  `id` int(11) NOT NULL,
  `lieu_id` int(11) NOT NULL,
  `etape_id` int(11) NOT NULL,
  `question` text NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `niveau` varchar(50) DEFAULT NULL,
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options`)),
  `bonne_reponse` varchar(255) DEFAULT NULL,
  `explication` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `question`
--

INSERT INTO `question` (`id`, `lieu_id`, `etape_id`, `question`, `type`, `niveau`, `options`, `bonne_reponse`, `explication`) VALUES
(1, 3, 8, 'Quel élément est représenté dans la série des Nymphéas ?', 'qcm', 'debutant', '[\"Des nénuphars\", \"Des montagnes\", \"Des bâtiments\"]', 'Des nénuphars', 'Les Nymphéas représentent des plantes aquatiques.'),
(2, 2, 5, 'Quel artiste a créé le jardin de Giverny ?', 'qcm', 'debutant', '[\"Claude Monet\", \"Vincent van Gogh\", \"Pablo Picasso\"]', 'Claude Monet', 'Claude Monet a aménagé ce jardin.'),
(3, 3, 7, 'Quel type de pont trouve-t-on dans le jardin d\'eau ?', 'qcm', 'debutant', '[\"Un pont japonais\", \"Un pont romain\", \"Un pont suspendu\"]', 'Un pont japonais', 'Le pont japonais est un élément emblématique du jardin.');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id`, `username`, `email`, `password_hash`) VALUES
(1, 'test_user', 'test@example.com', 'HASH_A_REMPLACER_AVEC_PASSWORD_HASH');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `contribution`
--
ALTER TABLE `contribution`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_contribution_user` (`user_id`),
  ADD KEY `fk_contribution_lieu` (`lieu_id`),
  ADD KEY `fk_contribution_etape_lieu` (`etape_id`,`lieu_id`);

--
-- Index pour la table `etape`
--
ALTER TABLE `etape`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_etape_lieu` (`id`,`lieu_id`),
  ADD KEY `fk_etape_lieu` (`lieu_id`);

--
-- Index pour la table `lieu`
--
ALTER TABLE `lieu`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `oeuvre`
--
ALTER TABLE `oeuvre`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_oeuvre_lieu` (`lieu_id`),
  ADD KEY `fk_oeuvre_etape_lieu` (`etape_id`,`lieu_id`);

--
-- Index pour la table `parcours`
--
ALTER TABLE `parcours`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `parcours_etape`
--
ALTER TABLE `parcours_etape`
  ADD PRIMARY KEY (`parcours_id`,`etape_id`),
  ADD KEY `fk_pe_etape` (`etape_id`);

--
-- Index pour la table `question`
--
ALTER TABLE `question`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_question_lieu` (`lieu_id`),
  ADD KEY `fk_question_etape_lieu` (`etape_id`,`lieu_id`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `contribution`
--
ALTER TABLE `contribution`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `etape`
--
ALTER TABLE `etape`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `lieu`
--
ALTER TABLE `lieu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `oeuvre`
--
ALTER TABLE `oeuvre`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `parcours`
--
ALTER TABLE `parcours`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `question`
--
ALTER TABLE `question`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `contribution`
--
ALTER TABLE `contribution`
  ADD CONSTRAINT `fk_contribution_etape_lieu` FOREIGN KEY (`etape_id`,`lieu_id`) REFERENCES `etape` (`id`, `lieu_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_contribution_lieu` FOREIGN KEY (`lieu_id`) REFERENCES `lieu` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_contribution_user` FOREIGN KEY (`user_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `etape`
--
ALTER TABLE `etape`
  ADD CONSTRAINT `fk_etape_lieu` FOREIGN KEY (`lieu_id`) REFERENCES `lieu` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `oeuvre`
--
ALTER TABLE `oeuvre`
  ADD CONSTRAINT `fk_oeuvre_etape_lieu` FOREIGN KEY (`etape_id`,`lieu_id`) REFERENCES `etape` (`id`, `lieu_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_oeuvre_lieu` FOREIGN KEY (`lieu_id`) REFERENCES `lieu` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `parcours_etape`
--
ALTER TABLE `parcours_etape`
  ADD CONSTRAINT `fk_pe_etape` FOREIGN KEY (`etape_id`) REFERENCES `etape` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pe_parcours` FOREIGN KEY (`parcours_id`) REFERENCES `parcours` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `question`
--
ALTER TABLE `question`
  ADD CONSTRAINT `fk_question_etape_lieu` FOREIGN KEY (`etape_id`,`lieu_id`) REFERENCES `etape` (`id`, `lieu_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_question_lieu` FOREIGN KEY (`lieu_id`) REFERENCES `lieu` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
