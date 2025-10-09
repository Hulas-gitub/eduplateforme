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

-- --------------------------------------------------------
-- VUES UTILES POUR LES EMPLOIS DU TEMPS
-- --------------------------------------------------------

--
-- Vue pour l'emploi du temps des professeurs
--
CREATE OR REPLACE VIEW `v_emploi_temps_professeur` AS
SELECT 
    p.id_professeur,
    CONCAT(p.nom, ' ', p.prenom) AS professeur,
    s.jour_semaine,
    s.heure_debut,
    s.heure_fin,
    s.salle,
    c.titre_cours,
    m.nom_matiere,
    c.niveau_etude,
    c.annee_scolaire,
    s.statut
FROM seances_cours s
JOIN cours c ON s.id_cours = c.id_cours
JOIN professeur p ON c.id_professeur = p.id_professeur
JOIN matiere m ON c.id_matiere = m.id_matiere
WHERE s.statut IN ('planifié', 'effectué')
ORDER BY 
    p.id_professeur,
    FIELD(s.jour_semaine, 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'),
    s.heure_debut;

--
-- Vue pour l'emploi du temps des élèves
--
CREATE OR REPLACE VIEW `v_emploi_temps_eleve` AS
SELECT 
    e.id_eleve,
    CONCAT(e.nom_eleve, ' ', e.prenom_eleve) AS eleve,
    e.niveau_etude AS niveau_eleve,
    s.jour_semaine,
    s.heure_debut,
    s.heure_fin,
    s.salle,
    c.titre_cours,
    m.nom_matiere,
    CONCAT(p.nom, ' ', p.prenom) AS professeur,
    c.annee_scolaire,
    s.statut
FROM inscription i
JOIN eleve e ON i.id_eleve = e.id_eleve
JOIN matiere m ON i.id_matiere = m.id_matiere
JOIN cours c ON c.id_matiere = m.id_matiere AND c.niveau_etude = e.niveau_etude
JOIN seances_cours s ON s.id_cours = c.id_cours
JOIN professeur p ON c.id_professeur = p.id_professeur
WHERE i.statut_inscription = 'validée'
  AND s.statut IN ('planifié', 'effectué')
ORDER BY 
    e.id_eleve,
    FIELD(s.jour_semaine, 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'),
    s.heure_debut;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- ============================================
-- INSERTIONS DE DONNÉES POUR EDUPLATEFORME
-- Base de données : eduplateforme
-- Date: 07 octobre 2025
-- ============================================

-- ============================================
-- 1. INSERTION DANS LA TABLE ADMIN
-- ============================================

INSERT INTO `admin` (`nom_admin`, `prenom_admin`, `email_admin`, `telephone_admin`, `mot_de_passe_admin`, `statut`) VALUES
('Admin', 'System', 'admin@ecole.ga', '+241 00 00 00 00', 'Hulas1998', 'actif'),
('Dupont', 'Marie', 'marie.dupont@ecole.ga', '+241 01 23 45 67', 'Admin2024!', 'actif');

-- ============================================
-- 2. INSERTION DANS LA TABLE MATIERE
-- ============================================

INSERT INTO `matiere` (`nom_matiere`, `description_matiere`, `coefficient`, `statut`) VALUES
('Mathématiques', 'Cours de mathématiques générales', 4.00, 'active'),
('Physique-Chimie', 'Sciences physiques et chimie', 3.00, 'active'),
('Sciences de la Vie et de la Terre', 'Biologie et géologie', 2.00, 'active'),
('Français', 'Langue et littérature françaises', 3.00, 'active'),
('Anglais', 'Langue anglaise', 2.00, 'active'),
('Histoire-Géographie', 'Sciences humaines', 2.00, 'active'),
('Philosophie', 'Cours de philosophie', 3.00, 'active'),
('Sport', 'Éducation physique et sportive', 1.00, 'active'),
('Informatique', 'Technologies de l\'information', 2.00, 'active'),
('Économie', 'Sciences économiques et sociales', 2.00, 'active');

-- ============================================
-- 3. INSERTION DANS LA TABLE PROFESSEUR
-- ============================================

INSERT INTO `professeur` (`nom`, `prenom`, `email`, `telephone`, `quartier`, `mot_de_passe_professeur`, `date_embauche`, `statut`) VALUES
('Martin', 'Jean', 'jean.martin@ecole.ga', '+241 07 11 22 33', 'Quartier Glass', 'Prof2024!', '2020-09-01', 'actif'),
('Bernard', 'Sophie', 'sophie.bernard@ecole.ga', '+241 07 22 33 44', 'Quartier Nombakele', 'Prof2024!', '2019-09-01', 'actif'),
('Dubois', 'Pierre', 'pierre.dubois@ecole.ga', '+241 07 33 44 55', 'Quartier Lalala', 'Prof2024!', '2021-01-15', 'actif'),
('Leblanc', 'Marie', 'marie.leblanc@ecole.ga', '+241 07 44 55 66', 'Quartier Sablière', 'Prof2024!', '2018-09-01', 'actif'),
('Rousseau', 'Thomas', 'thomas.rousseau@ecole.ga', '+241 07 55 66 77', 'Quartier Isaac', 'Prof2024!', '2022-09-01', 'actif');

-- ============================================
-- 4. INSERTION DANS LA TABLE PROF_MATIERE
-- (Attribution des matières aux professeurs)
-- ============================================

-- Professeur Martin (Mathématiques, Physique, Informatique, Économie)
INSERT INTO `prof_matiere` (`id_professeur`, `id_matiere`, `annee_scolaire`, `statut`) VALUES
(1, 1, '2024-2025', 'actif'),  -- Mathématiques
(1, 2, '2024-2025', 'actif'),  -- Physique-Chimie
(1, 9, '2024-2025', 'actif'),  -- Informatique
(1, 10, '2024-2025', 'actif'); -- Économie

-- Professeur Bernard (Français, Philosophie, Histoire-Géo, Anglais)
INSERT INTO `prof_matiere` (`id_professeur`, `id_matiere`, `annee_scolaire`, `statut`) VALUES
(2, 4, '2024-2025', 'actif'),  -- Français
(2, 7, '2024-2025', 'actif'),  -- Philosophie
(2, 6, '2024-2025', 'actif'),  -- Histoire-Géographie
(2, 5, '2024-2025', 'actif');  -- Anglais

-- Professeur Dubois (SVT, Physique, Sport, Mathématiques)
INSERT INTO `prof_matiere` (`id_professeur`, `id_matiere`, `annee_scolaire`, `statut`) VALUES
(3, 3, '2024-2025', 'actif'),  -- SVT
(3, 2, '2024-2025', 'actif'),  -- Physique-Chimie
(3, 8, '2024-2025', 'actif'),  -- Sport
(3, 1, '2024-2025', 'actif');  -- Mathématiques

-- Professeur Leblanc (Anglais, Français, Histoire-Géo, Économie)
INSERT INTO `prof_matiere` (`id_professeur`, `id_matiere`, `annee_scolaire`, `statut`) VALUES
(4, 5, '2024-2025', 'actif'),  -- Anglais
(4, 4, '2024-2025', 'actif'),  -- Français
(4, 6, '2024-2025', 'actif'),  -- Histoire-Géographie
(4, 10, '2024-2025', 'actif'); -- Économie

-- Professeur Rousseau (Informatique, Mathématiques, Physique, SVT)
INSERT INTO `prof_matiere` (`id_professeur`, `id_matiere`, `annee_scolaire`, `statut`) VALUES
(5, 9, '2024-2025', 'actif'),  -- Informatique
(5, 1, '2024-2025', 'actif'),  -- Mathématiques
(5, 2, '2024-2025', 'actif'),  -- Physique-Chimie
(5, 3, '2024-2025', 'actif');  -- SVT

-- ============================================
-- 5. INSERTION DANS LA TABLE ELEVE
-- ============================================

INSERT INTO `eleve` (`nom_eleve`, `prenom_eleve`, `email_eleve`, `telephone`, `date_naissance`, `niveau_etude`, `sexe`, `mot_de_passe`, `statut`) VALUES
('Mbadinga', 'Jean', 'jean.mbadinga@student.ga', '+241 06 11 11 11', '2007-03-15', 'Tle C', 'M', 'Eleve2024!', 'actif'),
('Nguema', 'Marie', 'marie.nguema@student.ga', '+241 06 22 22 22', '2007-07-22', 'Tle C', 'F', 'Eleve2024!', 'actif'),
('Obame', 'Paul', 'paul.obame@student.ga', '+241 06 33 33 33', '2008-01-10', '1ère S', 'M', 'Eleve2024!', 'actif'),
('Mintsa', 'Sarah', 'sarah.mintsa@student.ga', '+241 06 44 44 44', '2008-05-18', '1ère S', 'F', 'Eleve2024!', 'actif'),
('Ovono', 'David', 'david.ovono@student.ga', '+241 06 55 55 55', '2009-11-25', '2nde S', 'M', 'Eleve2024!', 'actif'),
('Makanga', 'Lisa', 'lisa.makanga@student.ga', '+241 06 66 66 66', '2009-09-08', '2nde S', 'F', 'Eleve2024!', 'actif');

-- ============================================
-- 6. INSERTION DANS LA TABLE INSCRIPTION
-- (Inscription des élèves aux matières)
-- ============================================

-- Élève Jean Mbadinga (Tle C) - 5 matières
INSERT INTO `inscription` (`id_eleve`, `id_matiere`, `frais_inscription`, `statut_inscription`, `annee_scolaire`) VALUES
(1, 1, 50000.00, 'validée', '2024-2025'),  -- Mathématiques
(1, 2, 50000.00, 'validée', '2024-2025'),  -- Physique-Chimie
(1, 3, 40000.00, 'validée', '2024-2025'),  -- SVT
(1, 4, 45000.00, 'validée', '2024-2025'),  -- Français
(1, 7, 45000.00, 'validée', '2024-2025');  -- Philosophie

-- Élève Marie Nguema (Tle C) - 5 matières
INSERT INTO `inscription` (`id_eleve`, `id_matiere`, `frais_inscription`, `statut_inscription`, `annee_scolaire`) VALUES
(2, 1, 50000.00, 'validée', '2024-2025'),  -- Mathématiques
(2, 2, 50000.00, 'validée', '2024-2025'),  -- Physique-Chimie
(2, 5, 40000.00, 'validée', '2024-2025'),  -- Anglais
(2, 6, 40000.00, 'validée', '2024-2025'),  -- Histoire-Géographie
(2, 9, 45000.00, 'validée', '2024-2025');  -- Informatique

-- Élève Paul Obame (1ère S) - 4 matières
INSERT INTO `inscription` (`id_eleve`, `id_matiere`, `frais_inscription`, `statut_inscription`, `annee_scolaire`) VALUES
(3, 1, 50000.00, 'validée', '2024-2025'),  -- Mathématiques
(3, 2, 50000.00, 'validée', '2024-2025'),  -- Physique-Chimie
(3, 3, 40000.00, 'validée', '2024-2025'),  -- SVT
(3, 4, 45000.00, 'validée', '2024-2025');  -- Français

-- Élève Sarah Mintsa (1ère S) - 4 matières
INSERT INTO `inscription` (`id_eleve`, `id_matiere`, `frais_inscription`, `statut_inscription`, `annee_scolaire`) VALUES
(4, 1, 50000.00, 'validée', '2024-2025'),  -- Mathématiques
(4, 5, 40000.00, 'validée', '2024-2025'),  -- Anglais
(4, 9, 45000.00, 'validée', '2024-2025'),  -- Informatique
(4, 8, 30000.00, 'validée', '2024-2025');  -- Sport

-- Élève David Ovono (2nde S) - 3 matières
INSERT INTO `inscription` (`id_eleve`, `id_matiere`, `frais_inscription`, `statut_inscription`, `annee_scolaire`) VALUES
(5, 1, 45000.00, 'validée', '2024-2025'),  -- Mathématiques
(5, 2, 45000.00, 'validée', '2024-2025'),  -- Physique-Chimie
(5, 4, 40000.00, 'validée', '2024-2025');  -- Français

-- Élève Lisa Makanga (2nde S) - 3 matières
INSERT INTO `inscription` (`id_eleve`, `id_matiere`, `frais_inscription`, `statut_inscription`, `annee_scolaire`) VALUES
(6, 1, 45000.00, 'validée', '2024-2025'),  -- Mathématiques
(6, 5, 40000.00, 'validée', '2024-2025'),  -- Anglais
(6, 3, 40000.00, 'validée', '2024-2025');  -- SVT

-- ============================================
-- 7. INSERTION DANS LA TABLE COURS
-- ============================================

-- Cours de Mathématiques pour Tle C (Prof Martin)
INSERT INTO `cours` (`titre_cours`, `description_cours`, `contenu_cours`, `id_matiere`, `id_professeur`, `niveau_etude`, `annee_scolaire`, `semestre`, `statut`) VALUES
('Mathématiques - Analyse', 'Cours d\'analyse mathématique pour Terminale C', 'Fonctions, dérivées, intégrales, équations différentielles', 1, 1, 'Tle C', '2024-2025', '1', 'publié'),
('Mathématiques - Probabilités', 'Cours de probabilités pour Terminale C', 'Lois de probabilités, statistiques, variables aléatoires', 1, 1, 'Tle C', '2024-2025', '1', 'publié');

-- Cours de Physique pour Tle C (Prof Martin)
INSERT INTO `cours` (`titre_cours`, `description_cours`, `contenu_cours`, `id_matiere`, `id_professeur`, `niveau_etude`, `annee_scolaire`, `semestre`, `statut`) VALUES
('Physique - Mécanique', 'Cours de mécanique pour Terminale C', 'Cinématique, dynamique, énergie, travail et puissance', 2, 1, 'Tle C', '2024-2025', '1', 'publié');

-- Cours de Français pour 1ère S (Prof Bernard)
INSERT INTO `cours` (`titre_cours`, `description_cours`, `contenu_cours`, `id_matiere`, `id_professeur`, `niveau_etude`, `annee_scolaire`, `semestre`, `statut`) VALUES
('Français - Littérature', 'Cours de littérature française pour Première S', 'Romans du XIXe siècle, poésie, théâtre classique', 4, 2, '1ère S', '2024-2025', '1', 'publié');

-- Cours d'Anglais pour 2nde S (Prof Leblanc)
INSERT INTO `cours` (`titre_cours`, `description_cours`, `contenu_cours`, `id_matiere`, `id_professeur`, `niveau_etude`, `annee_scolaire`, `semestre`, `statut`) VALUES
('Anglais - Grammaire', 'Cours de grammaire anglaise pour Seconde S', 'Temps verbaux, structures grammaticales, vocabulaire', 5, 4, '2nde S', '2024-2025', '1', 'publié');

-- Cours d'Informatique pour Tle C (Prof Rousseau)
INSERT INTO `cours` (`titre_cours`, `description_cours`, `contenu_cours`, `id_matiere`, `id_professeur`, `niveau_etude`, `annee_scolaire`, `semestre`, `statut`) VALUES
('Informatique - Programmation', 'Introduction à la programmation pour Terminale C', 'Algorithmes, Python, structures de données', 9, 5, 'Tle C', '2024-2025', '1', 'publié');

-- ============================================
-- 8. INSERTION DANS LA TABLE SEANCES_COURS
-- (Emploi du temps - 2 à 3 séances par cours)
-- ============================================

-- Séances pour Mathématiques - Analyse (Tle C) - 3 fois par semaine
INSERT INTO `seances_cours` (`id_cours`, `jour_semaine`, `heure_debut`, `heure_fin`, `salle`, `statut`) VALUES
(1, 'Lundi', '08:00:00', '10:00:00', 'Salle 201', 'planifié'),
(1, 'Mercredi', '10:00:00', '12:00:00', 'Salle 201', 'planifié'),
(1, 'Vendredi', '08:00:00', '10:00:00', 'Salle 201', 'planifié');

-- Séances pour Mathématiques - Probabilités (Tle C) - 2 fois par semaine
INSERT INTO `seances_cours` (`id_cours`, `jour_semaine`, `heure_debut`, `heure_fin`, `salle`, `statut`) VALUES
(2, 'Mardi', '14:00:00', '16:00:00', 'Salle 202', 'planifié'),
(2, 'Jeudi', '08:00:00', '10:00:00', 'Salle 202', 'planifié');

-- Séances pour Physique - Mécanique (Tle C) - 3 fois par semaine
INSERT INTO `seances_cours` (`id_cours`, `jour_semaine`, `heure_debut`, `heure_fin`, `salle`, `statut`) VALUES
(3, 'Lundi', '14:00:00', '16:00:00', 'Labo Physique', 'planifié'),
(3, 'Mercredi', '08:00:00', '10:00:00', 'Labo Physique', 'planifié'),
(3, 'Vendredi', '14:00:00', '16:00:00', 'Labo Physique', 'planifié');

-- Séances pour Français - Littérature (1ère S) - 2 fois par semaine
INSERT INTO `seances_cours` (`id_cours`, `jour_semaine`, `heure_debut`, `heure_fin`, `salle`, `statut`) VALUES
(4, 'Mardi', '08:00:00', '10:00:00', 'Salle 105', 'planifié'),
(4, 'Jeudi', '10:00:00', '12:00:00', 'Salle 105', 'planifié');

-- Séances pour Anglais - Grammaire (2nde S) - 2 fois par semaine
INSERT INTO `seances_cours` (`id_cours`, `jour_semaine`, `heure_debut`, `heure_fin`, `salle`, `statut`) VALUES
(5, 'Lundi', '10:00:00', '12:00:00', 'Salle 210', 'planifié'),
(5, 'Jeudi', '14:00:00', '16:00:00', 'Salle 210', 'planifié');

-- Séances pour Informatique - Programmation (Tle C) - 3 fois par semaine
INSERT INTO `seances_cours` (`id_cours`, `jour_semaine`, `heure_debut`, `heure_fin`, `salle`, `statut`) VALUES
(6, 'Mardi', '10:00:00', '12:00:00', 'Salle Info 1', 'planifié'),
(6, 'Mercredi', '14:00:00', '16:00:00', 'Salle Info 1', 'planifié'),
(6, 'Vendredi', '10:00:00', '12:00:00', 'Salle Info 1', 'planifié');

-- ============================================
-- 9. INSERTION DANS LA TABLE DEVOIR
-- ============================================

-- Devoir de Mathématiques pour Tle C
INSERT INTO `devoir` (`titre_devoir`, `description_devoir`, `enonce_devoir`, `date_limite`, `note_max`, `id_matiere`, `id_professeur`, `niveau_etude`, `type_devoir`, `statut`) VALUES
('Devoir de Mathématiques - Chapitre 1', 'Évaluation sur les fonctions et dérivées', 'Exercice 1: Étudier la fonction f(x) = x^3 - 3x + 2\nExercice 2: Calculer les dérivées...', '2025-10-15 23:59:00', 20.00, 1, 1, 'Tle C', 'devoir_maison', 'publié');

-- Contrôle de Physique pour Tle C
INSERT INTO `devoir` (`titre_devoir`, `description_devoir`, `enonce_devoir`, `date_limite`, `note_max`, `id_matiere`, `id_professeur`, `niveau_etude`, `type_devoir`, `statut`) VALUES
('Contrôle de Physique - Mécanique', 'Contrôle sur la cinématique et la dynamique', 'Problème 1: Un mobile se déplace...\nProblème 2: Force et accélération...', '2025-10-20 10:00:00', 20.00, 2, 1, 'Tle C', 'contrôle', 'publié');

-- Exercice de Français pour 1ère S
INSERT INTO `devoir` (`titre_devoir`, `description_devoir`, `enonce_devoir`, `date_limite`, `note_max`, `id_matiere`, `id_professeur`, `niveau_etude`, `type_devoir`, `statut`) VALUES
('Dissertation - Le Roman', 'Dissertation sur le roman du XIXe siècle', 'Sujet: En quoi le roman réaliste reflète-t-il la société de son époque?', '2025-10-25 23:59:00', 20.00, 4, 2, '1ère S', 'devoir_maison', 'publié');

-- ============================================
-- FIN DES INSERTIONS
-- ============================================

SELECT 'Insertions terminées avec succès!' AS status;
SELECT 'Nombre total d\'enregistrements insérés:' AS info;
SELECT 
    (SELECT COUNT(*) FROM admin) AS admins,
    (SELECT COUNT(*) FROM matiere) AS matieres,
    (SELECT COUNT(*) FROM professeur) AS professeurs,
    (SELECT COUNT(*) FROM prof_matiere) AS attributions,
    (SELECT COUNT(*) FROM eleve) AS eleves,
    (SELECT COUNT(*) FROM inscription) AS inscriptions,
    (SELECT COUNT(*) FROM cours) AS cours,
    (SELECT COUNT(*) FROM seances_cours) AS seances,
    (SELECT COUNT(*) FROM devoir) AS devoirs;