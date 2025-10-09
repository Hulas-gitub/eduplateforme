-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 07 oct. 2025 à 15:30
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12
-- BASE DE DONNÉES MISE À JOUR AVEC :
-- - Table prof_matiere (relation Many-to-Many)
-- - Table seances_cours (emploi du temps)
-- - Modifications sur cours, devoir, inscription
-- - Suppression de emploi_temps_prof et niveau_etude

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
(1, 'Admin', 'System', 'admin@ecole.ga', '+241 00 00 00 00', 'Hulas1998', '2025-09-30 20:19:14', 'actif');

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
  `id_matiere` int(11) DEFAULT NULL,
  `id_professeur` int(11) DEFAULT NULL,
  `niveau_etude` varchar(50) NOT NULL,
  `annee_scolaire` varchar(9) NOT NULL,
  `semestre` enum('1','2') DEFAULT '1',
  `statut` enum('brouillon','publié','archivé') DEFAULT 'brouillon'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `id_matiere` int(11) DEFAULT NULL,
  `id_professeur` int(11) DEFAULT NULL,
  `niveau_etude` varchar(50) NOT NULL,
  `type_devoir` enum('contrôle','devoir_maison','exercice','projet') NOT NULL,
  `statut` enum('brouillon','publié','fermé') DEFAULT 'brouillon'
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

-- --------------------------------------------------------

--
-- Structure de la table `prof_matiere` (NOUVELLE TABLE)
-- Relation Many-to-Many entre professeurs et matières
--

CREATE TABLE `prof_matiere` (
  `id_prof_matiere` int(11) NOT NULL,
  `id_professeur` int(11) NOT NULL,
  `id_matiere` int(11) NOT NULL,
  `date_attribution` timestamp NOT NULL DEFAULT current_timestamp(),
  `annee_scolaire` varchar(9) NOT NULL,
  `statut` enum('actif','inactif') DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `seances_cours` (NOUVELLE TABLE)
-- Gestion des séances/emploi du temps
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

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
-- Index pour la table `eleve`
--
ALTER TABLE `eleve`
  ADD PRIMARY KEY (`id_eleve`),
  ADD UNIQUE KEY `email_eleve` (`email_eleve`),
  ADD UNIQUE KEY `telephone` (`telephone`),
  ADD KEY `idx_eleve_nom` (`nom_eleve`,`prenom_eleve`);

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
-- Index pour la table `note_devoir`
--
ALTER TABLE `note_devoir`
  ADD PRIMARY KEY (`id_note`),
  ADD KEY `fk_note_devoir_devoir` (`id_devoir`),
  ADD KEY `fk_note_devoir_eleve` (`id_eleve`);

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
  MODIFY `id_cours` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `devoir`
--
ALTER TABLE `devoir`
  MODIFY `id_devoir` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `eleve`
--
ALTER TABLE `eleve`
  MODIFY `id_eleve` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `inscription`
--
ALTER TABLE `inscription`
  MODIFY `id_inscription` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `matiere`
--
ALTER TABLE `matiere`
  MODIFY `id_matiere` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `note_devoir`
--
ALTER TABLE `note_devoir`
  MODIFY `id_note` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `professeur`
--
ALTER TABLE `professeur`
  MODIFY `id_professeur` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `prof_matiere`
--
ALTER TABLE `prof_matiere`
  MODIFY `id_prof_matiere` int(11) NOT NULL AUTO_INCREMENT;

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
-- Contraintes pour la table `inscription`
--
ALTER TABLE `inscription`
  ADD CONSTRAINT `fk_inscription_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id_eleve`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_inscription_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `note_devoir`
--
ALTER TABLE `note_devoir`
  ADD CONSTRAINT `fk_note_devoir_devoir` FOREIGN KEY (`id_devoir`) REFERENCES `devoir` (`id_devoir`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_note_devoir_eleve` FOREIGN KEY (`id_eleve`) REFERENCES `eleve` (`id_eleve`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `prof_matiere`
--
ALTER TABLE `prof_matiere`
  ADD CONSTRAINT `fk_prof_matiere_professeur` FOREIGN KEY (`id_professeur`) REFERENCES `professeur` (`id_professeur`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_prof_matiere_matiere` FOREIGN KEY (`id_matiere`) REFERENCES `matiere` (`id_matiere`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `seances_cours`
--
ALTER TABLE `seances_cours`
  ADD CONSTRAINT `fk_seance_cours` FOREIGN KEY (`id_cours`) REFERENCES `cours` (`id_cours`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `chk_heures_valides` CHECK (`heure_debut` >= '08:00:00' and `heure_debut` < '18:00:00' and `heure_fin` > `heure_debut` and `heure_fin` <= '18:00:00');

COMMIT;
