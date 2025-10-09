-- phpMyAdmin SQL Dump - VERSION CORRIGÉE
-- Base de données : `eduplateforme`
-- Toutes les relations entre tables sont correctement définies

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Suppression de la base si elle existe
DROP DATABASE IF EXISTS `eduplateforme`;
CREATE DATABASE `eduplateforme` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `eduplateforme`;

-- --------------------------------------------------------
-- Structure de la table `admin`
-- --------------------------------------------------------

CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL AUTO_INCREMENT,
  `nom_admin` varchar(50) NOT NULL,
  `prenom_admin` varchar(50) NOT NULL,
  `email_admin` varchar(100) NOT NULL,
  `telephone_admin` varchar(20) DEFAULT NULL,
  `mot_de_passe_admin` varchar(255) NOT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `statut` enum('actif','inactif') DEFAULT 'actif',
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `email_admin` (`email_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Données de la table `admin`
INSERT INTO `admin` (`id_admin`, `nom_admin`, `prenom_admin`, `email_admin`, `telephone_admin`, `mot_de_passe_admin`, `date_creation`, `statut`) VALUES
(1, 'Admin', 'System', 'admin@ecole.ga', '+241 00 00 00 00', 'Hulas1998', '2025-09-30 20:19:14', 'actif');

-- --------------------------------------------------------
-- Structure de la table `matiere`
-- --------------------------------------------------------

CREATE TABLE `matiere` (
  `id_matiere` int(11) NOT NULL AUTO_INCREMENT,
  `nom_matiere` varchar(50) NOT NULL,
  `description_matiere` text DEFAULT NULL,
  `coefficient` decimal(3,2) DEFAULT 1.00,
  `statut` enum('active','inactive') DEFAULT 'active',
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_matiere`),
  UNIQUE KEY `nom_matiere` (`nom_matiere`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `professeur`
-- --------------------------------------------------------

CREATE TABLE `professeur` (
  `id_professeur` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `quartier` varchar(100) DEFAULT NULL,
  `mot_de_passe_professeur` varchar(255) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `date_embauche` date DEFAULT NULL,
  `statut` enum('actif','inactif','suspendu') DEFAULT 'actif',
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_professeur`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `telephone` (`telephone`),
  KEY `idx_professeur_nom` (`nom`,`prenom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `eleve`
-- --------------------------------------------------------

CREATE TABLE `eleve` (
  `id_eleve` int(11) NOT NULL AUTO_INCREMENT,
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
  `statut` enum('actif','inactif','suspendu') DEFAULT 'actif',
  PRIMARY KEY (`id_eleve`),
  UNIQUE KEY `email_eleve` (`email_eleve`),
  UNIQUE KEY `telephone` (`telephone`),
  KEY `idx_eleve_nom` (`nom_eleve`,`prenom_eleve`),
  KEY `idx_eleve_niveau` (`niveau_etude`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `prof_matiere` (Relation Many-to-Many)
-- --------------------------------------------------------

CREATE TABLE `prof_matiere` (
  `id_prof_matiere` int(11) NOT NULL AUTO_INCREMENT,
  `id_professeur` int(11) NOT NULL,
  `id_matiere` int(11) NOT NULL,
  `date_attribution` timestamp NOT NULL DEFAULT current_timestamp(),
  `annee_scolaire` varchar(9) NOT NULL,
  `statut` enum('actif','inactif') DEFAULT 'actif',
  PRIMARY KEY (`id_prof_matiere`),
  UNIQUE KEY `unique_prof_matiere_annee` (`id_professeur`,`id_matiere`,`annee_scolaire`),
  KEY `fk_prof_matiere_professeur` (`id_professeur`),
  KEY `fk_prof_matiere_matiere` (`id_matiere`),
  KEY `idx_prof_matiere_annee` (`annee_scolaire`),
  CONSTRAINT `fk_prof_matiere_professeur` FOREIGN KEY (`id_professeur`) REFERENCES `professeur` (`id_professeur`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_prof_matiere_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `inscription`
-- --------------------------------------------------------

CREATE TABLE `inscription` (
  `id_inscription` int(11) NOT NULL AUTO_INCREMENT,
  `id_eleve` int(11) NOT NULL,
  `id_matiere` int(11) NOT NULL,
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp(),
  `frais_inscription` decimal(10,2) DEFAULT NULL,
  `statut_inscription` enum('en_attente','validée','annulée') DEFAULT 'en_attente',
  `annee_scolaire` varchar(9) NOT NULL,
  PRIMARY KEY (`id_inscription`),
  KEY `fk_inscription_eleve` (`id_eleve`),
  KEY `fk_inscription_matiere` (`id_matiere`),
  KEY `idx_inscription_annee` (`annee_scolaire`),
  KEY `idx_inscription_eleve_matiere` (`id_eleve`,`id_matiere`),
  CONSTRAINT `fk_inscription_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id_eleve`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_inscription_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `cours`
-- --------------------------------------------------------

CREATE TABLE `cours` (
  `id_cours` int(11) NOT NULL AUTO_INCREMENT,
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
  `statut` enum('brouillon','publié','archivé') DEFAULT 'brouillon',
  PRIMARY KEY (`id_cours`),
  KEY `fk_cours_matiere` (`id_matiere`),
  KEY `fk_cours_professeur` (`id_professeur`),
  KEY `idx_cours_niveau` (`niveau_etude`),
  KEY `idx_cours_annee` (`annee_scolaire`),
  KEY `idx_cours_prof_annee` (`id_professeur`,`annee_scolaire`),
  CONSTRAINT `fk_cours_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cours_professeur` FOREIGN KEY (`id_professeur`) REFERENCES `professeur` (`id_professeur`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `seances_cours` (Emploi du temps)
-- --------------------------------------------------------

CREATE TABLE `seances_cours` (
  `id_seance` int(11) NOT NULL AUTO_INCREMENT,
  `id_cours` int(11) NOT NULL,
  `jour_semaine` enum('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi') NOT NULL,
  `heure_debut` time NOT NULL,
  `heure_fin` time NOT NULL,
  `salle` varchar(50) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `statut` enum('planifié','effectué','annulé','reporté') DEFAULT 'planifié',
  PRIMARY KEY (`id_seance`),
  KEY `fk_seance_cours` (`id_cours`),
  KEY `idx_seance_jour_heure` (`jour_semaine`,`heure_debut`),
  KEY `idx_seance_statut` (`statut`),
  CONSTRAINT `fk_seance_cours` FOREIGN KEY (`id_cours`) REFERENCES `cours` (`id_cours`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_heures_valides` CHECK (`heure_debut` >= '08:00:00' and `heure_debut` < '18:00:00' and `heure_fin` > `heure_debut` and `heure_fin` <= '18:00:00')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Structure de la table `devoir`
-- --------------------------------------------------------

CREATE TABLE `devoir` (
  `id_devoir` int(11) NOT NULL AUTO_INCREMENT,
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
  `statut` enum('brouillon','publié','fermé') DEFAULT 'brouillon',
  PRIMARY KEY (`id_devoir`),
  KEY `fk_devoir_matiere` (`id_matiere`),
  KEY `fk_devoir_professeur` (`id_professeur`),
  KEY `idx_devoir_niveau` (`niveau_etude`),
  KEY `idx_devoir_date_limite` (`date_limite`),
  CONSTRAINT `fk_devoir_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_devoir_professeur` FOREIGN KEY (`id_professeur`) REFERENCES `professeur` (`id_professeur`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
-- --------------------------------------------------------
-- VUES UTILES POUR LES EMPLOIS DU TEMPS
-- --------------------------------------------------------
