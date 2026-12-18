-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : jeu. 17 déc. 2026 à 19:53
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
CREATE DATABASE IF NOT EXISTS sae301
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE sae301;

-- --------------------------------------------------------

--
-- Structure de la table `contribution`
--

CREATE TABLE `contribution` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `lieu_id` int(11) NOT NULL,
  `etape_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `status` varchar(30) DEFAULT 'en_attente',
  `refusal_reason` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `pseudo` varchar(80) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `author_certified` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(1, 1, 'Le salon-atelier', 'Découvrez le premier atelier de Claude Monet.', 1, 0, 0, 5),
(2, 1, 'La salle à manger jaune', 'Une pièce décorée de jaune avec une collection d\'estampes japonaises.', 2, 4, 0, 3),
(3, 1, 'La cuisine bleue', 'Découvrez la cuisine aux carreaux de faïence bleus.', 3, 7, 0, 2),
(4, 2, 'La grande allée', 'Promenez-vous sous les arceaux de rosiers.', 1, 0, 0, 0),
(5, 2, 'Les parcelles de fleurs', 'Observez les différentes variétés de fleurs du jardin.', 2, 5, 0, 4),
(6, 2, 'Les capucines', 'Découvrez les capucines qui colorent les allées du jardin.', 3, 8, 0, 5),
(7, 3, 'Le pont japonais', 'Découvrez le célèbre pont vert couvert de glycines.', 1, 0, 0, 3),
(8, 3, 'L\'étang des Nymphéas', 'Observez les nénuphars et les reflets sur l\'eau.', 2, 4, 0, 6),
(9, 3, 'Les saules pleureurs', 'Découvrez les arbres qui entourent l\'étang.', 3, 8, 0, 2);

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
(1, 'La maison de Claude Monet', 'Découvrez la maison rose de Claude Monet, son salon-atelier, sa cuisine bleue et sa salle à manger jaune.', 'Giverny, France', 'models/maison.glb', 'assets/img/lieux/maison.webp'),
(2, 'Le Clos normand', 'Explorez le jardin de fleurs imaginé par Claude Monet, avec sa grande allée et ses nombreuses variétés florales.', 'Giverny, France', 'models/clos_normand.glb', 'assets/img/lieux/clos-normand.webp'),
(3, 'Le jardin d\'eau', 'Découvrez le pont japonais, les nymphéas, les saules pleureurs et l\'étang qui a inspiré Monet.', 'Giverny, France', 'models/jardin_eau.glb', 'assets/img/lieux/jardin-eau.webp');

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
(1, 3, 8, 'Les Nymphéas', 'Claude Monet', 1906, 'Une peinture représentant des nénuphars flottant sur l\'eau. Monet cherche à représenter les couleurs et les reflets de son jardin.', 'Cette série explore la dissolution des formes dans la lumière et les variations chromatiques des surfaces aquatiques. Monet développe une approche immersive de la perception, qui annonce certaines recherches de la peinture moderne.', 'assets/img/oeuvres/nympheas.webp'),
(2, 2, 4, 'Le jardin de Monet à Giverny', 'Claude Monet', 1900, 'Cette œuvre montre le jardin coloré de Monet avec ses fleurs et ses chemins.', 'La composition témoigne de l\'intérêt de Monet pour les variations lumineuses, les rythmes végétaux et la construction spatiale par la couleur.', 'assets/img/oeuvres/jardin-giverny.webp'),
(3, 3, 7, 'Le Pont japonais', 'Claude Monet', 1899, 'Monet représente le pont vert qui traverse son jardin d\'eau.', 'Cette composition illustre l\'influence des estampes japonaises et le travail sériel de Monet sur les variations atmosphériques d\'un même motif.', 'assets/img/oeuvres/pont-japonais.webp');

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
(1, 'Découverte de Giverny', 'Un parcours rapide pour découvrir les principaux espaces du domaine de Monet.', 'facile', 15, 1),
(2, 'Visite complète', 'Une exploration détaillée de la maison, du Clos normand et du jardin d\'eau.', 'intermediaire', 40, 1),
(3, 'Sur les traces des Nymphéas', 'Un parcours consacré au jardin d\'eau et aux inspirations artistiques de Monet.', 'facile', 20, 1);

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
(1, 1, 1, 'En quelle année Claude Monet s\'est-il installé à Giverny ?', 'qcm', 'debutant', '[\"1872\", \"1883\", \"1890\", \"1926\"]', '1883', 'Claude Monet s\'est installé à Giverny en 1883.'),
(2, 3, 8, 'Quel élément du jardin d\'eau a inspiré la série des Nymphéas ?', 'qcm', 'debutant', '[\"Le pont japonais\", \"L\'étang et ses nénuphars\", \"La maison rose\", \"Les capucines\"]', 'L\'étang et ses nénuphars', 'Monet a peint de nombreuses œuvres inspirées par son étang et ses nymphéas.'),
(3, 3, 7, 'Quelle influence artistique retrouve-t-on dans le jardin d\'eau ?', 'qcm', 'expert', '[\"L\'art italien\", \"L\'art japonais\", \"L\'art espagnol\", \"L\'art gothique\"]', 'L\'art japonais', 'Le pont japonais et l\'aménagement du jardin témoignent de l\'influence japonaise sur Monet.'),
(4, 1, 1, 'Quel tableau de Monet a donné son nom à l\'impressionnisme ?', 'qcm', 'debutant', '[\"Les Nymphéas\", \"La Gare Saint-Lazare\", \"Impression, soleil levant\", \"Les Coquelicots\"]', 'Impression, soleil levant', 'En 1874, un critique s\'est moqué du titre en surnommant Monet et ses amis « les impressionnistes ».'),
(5, 2, 6, 'Quelles fleurs Monet laissait-il envahir la grande allée du Clos normand ?', 'qcm', 'expert', '[\"Les tulipes\", \"Les orchidées\", \"Les tournesols\", \"Les capucines\"]', 'Les capucines', 'À la fin de l\'été, les capucines couvraient presque toute l\'allée.');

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
  ADD KEY `idx_contribution_status` (`status`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Contraintes pour les tables déchargées
--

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
