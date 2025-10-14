-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : ven. 10 oct. 2025 à 23:24
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `eduplateforme`
--

-- --------------------------------------------------------

--
-- Structure de la table `admin`
--

CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL,
  `nom_admin` varchar(50) NOT NULL,
  `prenom_admin` varchar(50) NOT NULL,
  `email_admin` varchar(100) NOT NULL,
  `telephone_admin` varchar(20) DEFAULT NULL,
  `mot_de_passe_admin` varchar(255) NOT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `statut` enum('actif','inactif') DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `admin`
--

INSERT INTO `admin` (`id_admin`, `nom_admin`, `prenom_admin`, `email_admin`, `telephone_admin`, `mot_de_passe_admin`, `date_creation`, `statut`) VALUES
(1, 'Franck', 'Vitalisse', 'franckvitalaisse@gmail.com', '+241 77 78 75 00', 'Franck2025', '2025-09-30 20:19:14', 'actif');

-- --------------------------------------------------------

--
-- Structure de la table `cours`
--

CREATE TABLE `cours` (
  `id_cours` int(11) NOT NULL,
  `titre_cours` varchar(200) NOT NULL,
  `description_cours` text DEFAULT NULL,
  `contenu_cours` longtext DEFAULT NULL,
  `support_cours` varchar(255) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_matiere` int(11) NOT NULL,
  `id_professeur` int(11) NOT NULL,
  `niveau_etude` varchar(50) NOT NULL,
  `annee_scolaire` varchar(9) NOT NULL,
  `semestre` enum('1','2') DEFAULT '1',
  `statut` enum('brouillon','publié','archivé') DEFAULT 'brouillon'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cours`
--

INSERT INTO `cours` (`id_cours`, `titre_cours`, `description_cours`, `contenu_cours`, `support_cours`, `date_creation`, `id_matiere`, `id_professeur`, `niveau_etude`, `annee_scolaire`, `semestre`, `statut`) VALUES
(1, 'Mathématiques - Analyse', 'Cours d\'analyse mathématique pour Terminale C', 'Fonctions, dérivées, intégrales, équations différentielles', NULL, '2025-10-08 11:11:48', 1, 1, 'Tle C', '2024-2025', '1', 'publié'),
(2, 'Mathématiques - Probabilités', 'Cours de probabilités pour Terminale C', 'Lois de probabilités, statistiques, variables aléatoires', NULL, '2025-10-08 11:11:48', 1, 1, 'Tle C', '2024-2025', '1', 'publié'),
(3, 'Physique - Mécanique', 'Cours de mécanique pour Terminale C', 'Cinématique, dynamique, énergie, travail et puissance', NULL, '2025-10-08 11:11:48', 2, 1, 'Tle C', '2024-2025', '1', 'publié'),
(4, 'Français - Littérature', 'Cours de littérature française pour Première S', 'Romans du XIXe siècle, poésie, théâtre classique', NULL, '2025-10-08 11:11:48', 4, 2, '1ère S', '2024-2025', '1', 'publié'),
(5, 'Anglais - Grammaire', 'Cours de grammaire anglaise pour Seconde S', 'Temps verbaux, structures grammaticales, vocabulaire', NULL, '2025-10-08 11:11:48', 5, 4, '2nde S', '2024-2025', '1', 'publié'),
(6, 'Informatique - Programmation', 'Introduction à la programmation pour Terminale C', 'Algorithmes, Python, structures de données', NULL, '2025-10-08 11:11:48', 9, 5, 'Tle C', '2024-2025', '1', 'publié');

-- --------------------------------------------------------

--
-- Structure de la table `devoir`
--

CREATE TABLE `devoir` (
  `id_devoir` int(11) NOT NULL,
  `titre_devoir` varchar(200) NOT NULL,
  `description_devoir` text DEFAULT NULL,
  `enonce_devoir` longtext NOT NULL,
  `fichier_enonce` varchar(255) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_limite` datetime NOT NULL,
  `note_max` decimal(4,2) DEFAULT 20.00,
  `id_matiere` int(11) NOT NULL,
  `id_professeur` int(11) NOT NULL,
  `niveau_etude` varchar(50) NOT NULL,
  `type_devoir` enum('contrôle','devoir_maison','exercice','projet') NOT NULL,
  `statut` enum('brouillon','publié','fermé') DEFAULT 'brouillon'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `devoir`
--

INSERT INTO `devoir` (`id_devoir`, `titre_devoir`, `description_devoir`, `enonce_devoir`, `fichier_enonce`, `date_creation`, `date_limite`, `note_max`, `id_matiere`, `id_professeur`, `niveau_etude`, `type_devoir`, `statut`) VALUES
(1, 'Devoir de Mathématiques - Chapitre 1', 'Évaluation sur les fonctions et dérivées', 'Exercice 1: Étudier la fonction f(x) = x^3 - 3x + 2\nExercice 2: Calculer les dérivées...', NULL, '2025-10-08 11:15:54', '2025-10-15 23:59:00', 20.00, 1, 1, 'Tle C', 'devoir_maison', 'publié'),
(2, 'Contrôle de Physique - Mécanique', 'Contrôle sur la cinématique et la dynamique', 'Problème 1: Un mobile se déplace...\nProblème 2: Force et accélération...', NULL, '2025-10-08 11:15:54', '2025-10-20 10:00:00', 20.00, 2, 1, 'Tle C', 'contrôle', 'publié'),
(3, 'Dissertation - Le Roman', 'Dissertation sur le roman du XIXe siècle', 'Sujet: En quoi le roman réaliste reflète-t-il la société de son époque?', NULL, '2025-10-08 11:15:54', '2025-10-25 23:59:00', 20.00, 4, 2, '1ère S', 'devoir_maison', 'publié');

-- --------------------------------------------------------

--
-- Structure de la table `devoirs_rendre`
--

CREATE TABLE `devoirs_rendre` (
  `id_devoir_rendre` int(11) NOT NULL,
  `id_devoir` int(11) NOT NULL,
  `id_eleve` int(11) NOT NULL,
  `titre_devoir` varchar(200) NOT NULL,
  `description_devoir` text DEFAULT NULL,
  `enonce_devoir` longtext NOT NULL,
  `fichier_enonce` varchar(255) DEFAULT NULL,
  `fichier_rendu` varchar(255) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_limite` datetime NOT NULL,
  `date_rendu` datetime DEFAULT NULL,
  `note_obtenue` decimal(4,2) DEFAULT NULL,
  `note_max` decimal(4,2) DEFAULT 20.00,
  `id_matiere` int(11) NOT NULL,
  `id_professeur` int(11) NOT NULL,
  `niveau_etude` varchar(50) NOT NULL,
  `type_devoir` enum('contrôle','devoir_maison','exercice','projet') NOT NULL,
  `statut` enum('en_attente','rendu','noté','en_retard') DEFAULT 'en_attente',
  `commentaire_professeur` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `eleve`
--

CREATE TABLE `eleve` (
  `id_eleve` int(11) NOT NULL,
  `nom_eleve` varchar(50) NOT NULL,
  `prenom_eleve` varchar(50) NOT NULL,
  `email_eleve` varchar(100) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `date_naissance` date NOT NULL,
  `niveau_etude` varchar(50) NOT NULL,
  `sexe` enum('M','F') NOT NULL,
  `photo_eleve` varchar(255) DEFAULT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp(),
  `statut` enum('actif','inactif','suspendu') DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `eleve`
--

INSERT INTO `eleve` (`id_eleve`, `nom_eleve`, `prenom_eleve`, `email_eleve`, `telephone`, `date_naissance`, `niveau_etude`, `sexe`, `photo_eleve`, `mot_de_passe`, `date_inscription`, `statut`) VALUES
(19, 'DKUYEMBI', 'FRANCK', 'hulasdjyembi@icloud.com', '06279348345', '2005-04-09', '1ère F4', 'M', NULL, '$2y$10$dcMSO377m3JQYBgwb8IKhOwkGFoes4gFTqh8F7bh1y7pUldZqaDDS', '2025-10-09 14:37:25', 'actif'),
(20, 'DKUYEMBI', 'Gedeon', 'benguedorcas0@gmail.com', '0627934835', '2007-03-09', '1ère S', 'F', NULL, '$2y$10$VpNHnVJn.P5UaPFsAzWbj..qpFWQohG/oCnv2WYiNaPYGmksJUG62', '2025-10-09 15:29:51', 'actif'),
(21, 'Sanders', 'Hulas', 'vwvvcsq@gmail.com', '077787284', '2010-02-09', '1ère F1', 'M', NULL, '$2y$10$U.V/.g6FpPHJvVxmIbHhQe1ATAqmNJKVaVQziVDw/LHdqrvBMrqOq', '2025-10-09 19:13:50', 'actif');

-- --------------------------------------------------------

--
-- Structure de la table `inscription`
--

CREATE TABLE `inscription` (
  `id_inscription` int(11) NOT NULL,
  `id_eleve` int(11) NOT NULL,
  `id_matiere` int(11) NOT NULL,
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp(),
  `frais_inscription` decimal(10,2) DEFAULT NULL,
  `statut_inscription` enum('en_attente','validée','annulée') DEFAULT 'en_attente',
  `annee_scolaire` varchar(9) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `inscription`
--

INSERT INTO `inscription` (`id_inscription`, `id_eleve`, `id_matiere`, `date_inscription`, `frais_inscription`, `statut_inscription`, `annee_scolaire`) VALUES
(25, 20, 9, '2025-10-10 11:13:48', 50000.00, 'annulée', '2024-2025'),
(29, 20, 6, '2025-10-10 11:13:48', 50000.00, 'en_attente', '2024-2025'),
(30, 20, 7, '2025-10-10 11:13:48', 50000.00, 'en_attente', '2024-2025'),
(42, 19, 7, '2025-10-10 12:00:35', 5000.00, 'annulée', '2024-2025'),
(43, 19, 10, '2025-10-10 12:48:42', 5000.00, 'en_attente', '2024-2025'),
(45, 19, 6, '2025-10-10 13:21:36', 5000.00, 'annulée', '2024-2025'),
(46, 20, 1, '2025-10-10 18:05:52', 5000.00, 'annulée', '2024-2025'),
(47, 20, 2, '2025-10-10 19:14:05', 5000.00, 'annulée', '2024-2025'),
(48, 20, 4, '2025-10-10 19:31:28', 5000.00, 'en_attente', '2024-2025'),
(49, 20, 5, '2025-10-10 19:31:28', 5000.00, 'en_attente', '2024-2025'),
(50, 19, 8, '2025-10-10 19:54:27', 5000.00, 'annulée', '2024-2025'),
(51, 19, 3, '2025-10-10 19:54:48', 5000.00, 'annulée', '2024-2025'),
(52, 19, 2, '2025-10-10 19:54:48', 5000.00, 'annulée', '2024-2025'),
(53, 19, 1, '2025-10-10 19:56:33', 5000.00, 'annulée', '2024-2025'),
(54, 19, 4, '2025-10-10 19:56:33', 5000.00, 'en_attente', '2024-2025'),
(55, 19, 5, '2025-10-10 19:56:33', 5000.00, 'en_attente', '2024-2025'),
(56, 19, 9, '2025-10-10 19:56:33', 5000.00, 'en_attente', '2024-2025');

-- --------------------------------------------------------

--
-- Structure de la table `matiere`
--

CREATE TABLE `matiere` (
  `id_matiere` int(11) NOT NULL,
  `nom_matiere` varchar(50) NOT NULL,
  `description_matiere` text DEFAULT NULL,
  `coefficient` decimal(3,2) DEFAULT 1.00,
  `statut` enum('active','inactive') DEFAULT 'active',
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `matiere`
--

INSERT INTO `matiere` (`id_matiere`, `nom_matiere`, `description_matiere`, `coefficient`, `statut`, `date_creation`) VALUES
(1, 'Mathématiques', 'Cours de mathématiques générales', 4.00, 'active', '2025-10-08 11:06:48'),
(2, 'Physique-Chimie', 'Sciences physiques et chimie', 3.00, 'active', '2025-10-08 11:06:48'),
(3, 'Sciences de la Vie et de la Terre', 'Biologie et géologie', 2.00, 'active', '2025-10-08 11:06:48'),
(4, 'Français', 'Langue et littérature françaises', 3.00, 'active', '2025-10-08 11:06:48'),
(5, 'Anglais', 'Langue anglaise', 2.00, 'active', '2025-10-08 11:06:48'),
(6, 'Histoire-Géographie', 'Sciences humaines', 2.00, 'active', '2025-10-08 11:06:48'),
(7, 'Philosophie', 'Cours de philosophie', 3.00, 'active', '2025-10-08 11:06:48'),
(8, 'Sport', 'Éducation physique et sportive', 1.00, 'active', '2025-10-08 11:06:48'),
(9, 'Informatique', 'Technologies de l\'information', 2.00, 'active', '2025-10-08 11:06:48'),
(10, 'Économie', 'Sciences économiques et sociales', 2.00, 'active', '2025-10-08 11:06:48');

-- --------------------------------------------------------

--
-- Structure de la table `professeur`
--

CREATE TABLE `professeur` (
  `id_professeur` int(11) NOT NULL,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `quartier` varchar(100) DEFAULT NULL,
  `mot_de_passe_professeur` varchar(255) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `date_embauche` date DEFAULT NULL,
  `statut` enum('actif','inactif','suspendu') DEFAULT 'actif',
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `professeur`
--

INSERT INTO `professeur` (`id_professeur`, `nom`, `prenom`, `email`, `telephone`, `quartier`, `mot_de_passe_professeur`, `photo`, `date_embauche`, `statut`, `date_creation`) VALUES
(1, 'Martin', 'Jean', 'jean.martin@ecole.ga', '+241 07 11 22 33', 'Quartier Glass', 'Prof2024!', NULL, '2020-09-01', 'actif', '2025-10-08 11:05:39'),
(2, 'Bernard', 'Sophie', 'sophie.bernard@ecole.ga', '+241 07 22 33 44', 'Quartier Nombakele', 'Prof2024!', NULL, '2019-09-01', 'actif', '2025-10-08 11:05:39'),
(3, 'Dubois', 'Pierre', 'pierre.dubois@ecole.ga', '+241 07 33 44 55', 'Quartier Lalala', 'Prof2024!', NULL, '2021-01-15', 'actif', '2025-10-08 11:05:39'),
(4, 'Leblanc', 'Marie', 'marie.leblanc@ecole.ga', '+241 07 44 55 66', 'Quartier Sablière', 'Prof2024!', NULL, '2018-09-01', 'actif', '2025-10-08 11:05:39'),
(5, 'Rousseau', 'Thomas', 'thomas.rousseau@ecole.ga', '+241 07 55 66 77', 'Quartier Isaac', 'Prof2024!', NULL, '2022-09-01', 'actif', '2025-10-08 11:05:39'),
(6, 'Jhonas', 'Suanguele', 'professeur@gmail.com', '0611111111', 'Centre ville', '$2y$10$UTwG1xLCfYP9ToB0g9r/TOV.W5.eKKr1mnMWLwmn3PJTdZD7BPkn.', NULL, NULL, 'actif', '2025-10-09 15:38:50');

-- --------------------------------------------------------

--
-- Structure de la table `prof_matiere`
--

CREATE TABLE `prof_matiere` (
  `id_prof_matiere` int(11) NOT NULL,
  `id_professeur` int(11) NOT NULL,
  `id_matiere` int(11) NOT NULL,
  `date_attribution` timestamp NOT NULL DEFAULT current_timestamp(),
  `annee_scolaire` varchar(9) NOT NULL,
  `statut` enum('actif','inactif') DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `prof_matiere`
--

INSERT INTO `prof_matiere` (`id_prof_matiere`, `id_professeur`, `id_matiere`, `date_attribution`, `annee_scolaire`, `statut`) VALUES
(1, 1, 1, '2025-10-08 11:07:39', '2024-2025', 'actif'),
(2, 1, 2, '2025-10-08 11:07:39', '2024-2025', 'actif'),
(3, 1, 9, '2025-10-08 11:07:39', '2024-2025', 'actif'),
(4, 1, 10, '2025-10-08 11:07:39', '2024-2025', 'actif'),
(5, 2, 4, '2025-10-08 11:08:44', '2024-2025', 'actif'),
(6, 2, 7, '2025-10-08 11:08:44', '2024-2025', 'actif'),
(7, 2, 6, '2025-10-08 11:08:44', '2024-2025', 'actif'),
(8, 2, 5, '2025-10-08 11:08:44', '2024-2025', 'actif'),
(9, 3, 3, '2025-10-08 11:08:44', '2024-2025', 'actif'),
(10, 3, 2, '2025-10-08 11:08:44', '2024-2025', 'actif'),
(11, 3, 8, '2025-10-08 11:08:44', '2024-2025', 'actif'),
(12, 3, 1, '2025-10-08 11:08:44', '2024-2025', 'actif'),
(13, 4, 5, '2025-10-08 11:08:45', '2024-2025', 'actif'),
(14, 4, 4, '2025-10-08 11:08:45', '2024-2025', 'actif'),
(15, 4, 6, '2025-10-08 11:08:45', '2024-2025', 'actif'),
(16, 4, 10, '2025-10-08 11:08:45', '2024-2025', 'actif'),
(17, 5, 9, '2025-10-08 11:08:45', '2024-2025', 'actif'),
(18, 5, 1, '2025-10-08 11:08:45', '2024-2025', 'actif'),
(19, 5, 2, '2025-10-08 11:08:45', '2024-2025', 'actif'),
(20, 5, 3, '2025-10-08 11:08:45', '2024-2025', 'actif');

-- --------------------------------------------------------

--
-- Structure de la table `seances_cours`
--

CREATE TABLE `seances_cours` (
  `id_seance` int(11) NOT NULL,
  `id_cours` int(11) NOT NULL,
  `jour_semaine` enum('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi') NOT NULL,
  `heure_debut` time NOT NULL,
  `heure_fin` time NOT NULL,
  `salle` varchar(50) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `statut` enum('planifié','effectué','annulé','reporté') DEFAULT 'planifié'
) ;

--
-- Déchargement des données de la table `seances_cours`
--

INSERT INTO `seances_cours` (`id_seance`, `id_cours`, `jour_semaine`, `heure_debut`, `heure_fin`, `salle`, `date_creation`, `statut`) VALUES
(1, 1, 'Lundi', '08:00:00', '10:00:00', 'Salle 201', '2025-10-08 11:14:36', 'planifié'),
(2, 1, 'Mercredi', '10:00:00', '12:00:00', 'Salle 201', '2025-10-08 11:14:36', 'planifié'),
(3, 1, 'Vendredi', '08:00:00', '10:00:00', 'Salle 201', '2025-10-08 11:14:36', 'planifié'),
(4, 2, 'Mardi', '14:00:00', '16:00:00', 'Salle 202', '2025-10-08 11:14:37', 'planifié'),
(5, 2, 'Jeudi', '08:00:00', '10:00:00', 'Salle 202', '2025-10-08 11:14:37', 'planifié'),
(6, 3, 'Lundi', '14:00:00', '16:00:00', 'Labo Physique', '2025-10-08 11:14:37', 'planifié'),
(7, 3, 'Mercredi', '08:00:00', '10:00:00', 'Labo Physique', '2025-10-08 11:14:37', 'planifié'),
(8, 3, 'Vendredi', '14:00:00', '16:00:00', 'Labo Physique', '2025-10-08 11:14:37', 'planifié'),
(9, 4, 'Mardi', '08:00:00', '10:00:00', 'Salle 105', '2025-10-08 11:14:37', 'planifié'),
(10, 4, 'Jeudi', '10:00:00', '12:00:00', 'Salle 105', '2025-10-08 11:14:37', 'planifié'),
(11, 5, 'Lundi', '10:00:00', '12:00:00', 'Salle 210', '2025-10-08 11:14:37', 'planifié'),
(12, 5, 'Jeudi', '14:00:00', '16:00:00', 'Salle 210', '2025-10-08 11:14:37', 'planifié'),
(13, 6, 'Mardi', '10:00:00', '12:00:00', 'Salle Info 1', '2025-10-08 11:14:37', 'planifié'),
(14, 6, 'Mercredi', '14:00:00', '16:00:00', 'Salle Info 1', '2025-10-08 11:14:37', 'planifié'),
(15, 6, 'Vendredi', '10:00:00', '12:00:00', 'Salle Info 1', '2025-10-08 11:14:37', 'planifié');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `email_admin` (`email_admin`);

--
-- Index pour la table `cours`
--
ALTER TABLE `cours`
  ADD PRIMARY KEY (`id_cours`),
  ADD KEY `fk_cours_matiere` (`id_matiere`),
  ADD KEY `fk_cours_professeur` (`id_professeur`),
  ADD KEY `idx_cours_niveau` (`niveau_etude`),
  ADD KEY `idx_cours_annee` (`annee_scolaire`),
  ADD KEY `idx_cours_prof_annee` (`id_professeur`,`annee_scolaire`);

--
-- Index pour la table `devoir`
--
ALTER TABLE `devoir`
  ADD PRIMARY KEY (`id_devoir`),
  ADD KEY `fk_devoir_matiere` (`id_matiere`),
  ADD KEY `fk_devoir_professeur` (`id_professeur`),
  ADD KEY `idx_devoir_niveau` (`niveau_etude`),
  ADD KEY `idx_devoir_date_limite` (`date_limite`);

--
-- Index pour la table `devoirs_rendre`
--
ALTER TABLE `devoirs_rendre`
  ADD PRIMARY KEY (`id_devoir_rendre`),
  ADD UNIQUE KEY `unique_eleve_devoir` (`id_eleve`,`id_devoir`),
  ADD KEY `fk_devoir_rendre_devoir` (`id_devoir`),
  ADD KEY `fk_devoir_rendre_eleve` (`id_eleve`),
  ADD KEY `fk_devoir_rendre_matiere` (`id_matiere`),
  ADD KEY `fk_devoir_rendre_professeur` (`id_professeur`),
  ADD KEY `idx_devoir_rendre_statut` (`statut`),
  ADD KEY `idx_devoir_rendre_eleve_matiere` (`id_eleve`,`id_matiere`),
  ADD KEY `idx_devoir_rendre_date_limite` (`date_limite`);

--
-- Index pour la table `eleve`
--
ALTER TABLE `eleve`
  ADD PRIMARY KEY (`id_eleve`),
  ADD UNIQUE KEY `email_eleve` (`email_eleve`),
  ADD UNIQUE KEY `telephone` (`telephone`),
  ADD KEY `idx_eleve_nom` (`nom_eleve`,`prenom_eleve`),
  ADD KEY `idx_eleve_niveau` (`niveau_etude`);

--
-- Index pour la table `inscription`
--
ALTER TABLE `inscription`
  ADD PRIMARY KEY (`id_inscription`),
  ADD KEY `fk_inscription_eleve` (`id_eleve`),
  ADD KEY `fk_inscription_matiere` (`id_matiere`),
  ADD KEY `idx_inscription_annee` (`annee_scolaire`),
  ADD KEY `idx_inscription_eleve_matiere` (`id_eleve`,`id_matiere`);

--
-- Index pour la table `matiere`
--
ALTER TABLE `matiere`
  ADD PRIMARY KEY (`id_matiere`),
  ADD UNIQUE KEY `nom_matiere` (`nom_matiere`);

--
-- Index pour la table `professeur`
--
ALTER TABLE `professeur`
  ADD PRIMARY KEY (`id_professeur`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `telephone` (`telephone`),
  ADD KEY `idx_professeur_nom` (`nom`,`prenom`);

--
-- Index pour la table `prof_matiere`
--
ALTER TABLE `prof_matiere`
  ADD PRIMARY KEY (`id_prof_matiere`),
  ADD UNIQUE KEY `unique_prof_matiere_annee` (`id_professeur`,`id_matiere`,`annee_scolaire`),
  ADD KEY `fk_prof_matiere_professeur` (`id_professeur`),
  ADD KEY `fk_prof_matiere_matiere` (`id_matiere`),
  ADD KEY `idx_prof_matiere_annee` (`annee_scolaire`);

--
-- Index pour la table `seances_cours`
--
ALTER TABLE `seances_cours`
  ADD PRIMARY KEY (`id_seance`),
  ADD KEY `fk_seance_cours` (`id_cours`),
  ADD KEY `idx_seance_jour_heure` (`jour_semaine`,`heure_debut`),
  ADD KEY `idx_seance_statut` (`statut`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `cours`
--
ALTER TABLE `cours`
  MODIFY `id_cours` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `devoir`
--
ALTER TABLE `devoir`
  MODIFY `id_devoir` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `devoirs_rendre`
--
ALTER TABLE `devoirs_rendre`
  MODIFY `id_devoir_rendre` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `eleve`
--
ALTER TABLE `eleve`
  MODIFY `id_eleve` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT pour la table `inscription`
--
ALTER TABLE `inscription`
  MODIFY `id_inscription` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT pour la table `matiere`
--
ALTER TABLE `matiere`
  MODIFY `id_matiere` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `professeur`
--
ALTER TABLE `professeur`
  MODIFY `id_professeur` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `prof_matiere`
--
ALTER TABLE `prof_matiere`
  MODIFY `id_prof_matiere` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pour la table `seances_cours`
--
ALTER TABLE `seances_cours`
  MODIFY `id_seance` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `cours`
--
ALTER TABLE `cours`
  ADD CONSTRAINT `fk_cours_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cours_professeur` FOREIGN KEY (`id_professeur`) REFERENCES `professeur` (`id_professeur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `devoir`
--
ALTER TABLE `devoir`
  ADD CONSTRAINT `fk_devoir_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_devoir_professeur` FOREIGN KEY (`id_professeur`) REFERENCES `professeur` (`id_professeur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `devoirs_rendre`
--
ALTER TABLE `devoirs_rendre`
  ADD CONSTRAINT `fk_devoir_rendre_devoir` FOREIGN KEY (`id_devoir`) REFERENCES `devoir` (`id_devoir`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_devoir_rendre_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id_eleve`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_devoir_rendre_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_devoir_rendre_professeur` FOREIGN KEY (`id_professeur`) REFERENCES `professeur` (`id_professeur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `inscription`
--
ALTER TABLE `inscription`
  ADD CONSTRAINT `fk_inscription_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id_eleve`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inscription_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `prof_matiere`
--
ALTER TABLE `prof_matiere`
  ADD CONSTRAINT `fk_prof_matiere_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_prof_matiere_professeur` FOREIGN KEY (`id_professeur`) REFERENCES `professeur` (`id_professeur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `seances_cours`
--
ALTER TABLE `seances_cours`
  ADD CONSTRAINT `fk_seance_cours` FOREIGN KEY (`id_cours`) REFERENCES `cours` (`id_cours`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
