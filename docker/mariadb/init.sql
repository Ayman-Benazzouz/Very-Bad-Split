-- phpMyAdmin SQL Dump
-- version 5.1.4
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost
-- Généré le : dim. 08 juin 2025 à 14:50
-- Version du serveur : 10.5.15-MariaDB-0+deb11u1
-- Version de PHP : 8.3.8

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `SAE4A_Q1B`
--
CREATE DATABASE IF NOT EXISTS `SAE4A_Q1B` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `SAE4A_Q1B`;

-- --------------------------------------------------------

--
-- Structure de la table `Depense`
--

CREATE TABLE IF NOT EXISTS `Depense` (
                                         `idDepense` int(11) NOT NULL,
    `idEvenement` int(11) DEFAULT NULL,
    `titreDepense` varchar(50) DEFAULT NULL,
    `dateDepense` datetime DEFAULT NULL,
    `montantDepense` float DEFAULT NULL,
    `loginPayeur` varchar(30) DEFAULT NULL,
    `devise` varchar(10) NOT NULL,
    `montantDevise` int(11) NOT NULL,
    PRIMARY KEY (`idDepense`),
    KEY `idEvenement` (`idEvenement`),
    KEY `loginPayeur` (`loginPayeur`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `Depense`
--

INSERT INTO `Depense` (`idDepense`, `idEvenement`, `titreDepense`, `dateDepense`, `montantDepense`, `loginPayeur`, `devise`, `montantDevise`) VALUES
                                                                                                                                                  (5, 3, 'DepMad', '2025-06-07 10:52:38', 9.57, 'benazzouza', 'MAD', 100),
                                                                                                                                                  (7, 5, 'test15', '2025-06-07 17:30:13', 30, 'benazzouza', 'EUR', 30),
                                                                                                                                                  (9, 7, 'fezefez', '2025-06-07 22:35:37', 1000, 'dupinn', 'EUR', 1000),
                                                                                                                                                  (10, 13, 'Tets', '2025-06-08 10:20:33', 9.57, 'test15', 'MAD', 100),
                                                                                                                                                  (13, 14, 'voyage 1', '2025-06-08 12:08:11', 60, 'bosskaine', 'EUR', 60),
                                                                                                                                                  (14, 14, 'voyage 2', '2025-06-08 12:14:58', 90, 'marzewskia', 'EUR', 90),
                                                                                                                                                  (15, 15, 'Essence', '2025-06-08 14:45:52', 90, 'marzewskia', 'EUR', 90);

-- --------------------------------------------------------

--
-- Structure de la table `Evenement`
--

CREATE TABLE IF NOT EXISTS `Evenement` (
                                           `idEvenement` int(11) NOT NULL,
    `loginProprietaire` varchar(30) DEFAULT NULL,
    `codeSecretEvenement` varchar(255) DEFAULT NULL,
    `titreEvenement` varchar(50) DEFAULT NULL,
    `dateEvenement` datetime DEFAULT NULL,
    PRIMARY KEY (`idEvenement`),
    KEY `loginProprietaire` (`loginProprietaire`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `Evenement`
--

INSERT INTO `Evenement` (`idEvenement`, `loginProprietaire`, `codeSecretEvenement`, `titreEvenement`, `dateEvenement`) VALUES
                                                                                                                           (3, 'benazzouza', 'YHCX2ZEen7G4YI8ozCOcUZmke5i26_wB', 'test', '2025-06-07 10:48:37'),
                                                                                                                           (4, 'test03', 'SHFlyq7dpmtU3IpQqyLMVoGN4rt30Va3', 'test', '2025-06-07 16:46:56'),
                                                                                                                           (5, 'test04', '3fYLEUEv10hHM1QdUQ06wBPUys_oRv__', 'test', '2025-06-07 16:56:10'),
                                                                                                                           (7, 'dupinn', 'TP9LWR9pcLLW5Fjix4mm6Di9Vixm6UCV', 'effe', '2025-06-07 21:13:28'),
                                                                                                                           (11, 'bosskaine', 'hR8KHKpWAWCiYiROA1lhkrbOVywJMDNl', 'test', '2025-06-08 07:31:38'),
                                                                                                                           (12, 'test12', 'tMNrhAUxVCiezUalKV92vGauHYcfPiog', 'test', '2025-06-08 09:41:22'),
                                                                                                                           (13, 'test15', 'CVLYNzEPUKW3KDSO6oEkxw_1pI1GW1X0', 'test', '2025-06-08 10:20:22'),
                                                                                                                           (14, 'bosskaine', 'bf24H5ppUynl_ZWTeK4KUdBtRucIdh4Z', 'test', '2025-06-08 12:07:01'),
                                                                                                                           (15, 'marzewskia', 'ZrnEf3n14zPeEHD0rlIGAALSS6LytqWS', 'Vacances', '2025-06-08 14:45:21');

-- --------------------------------------------------------

--
-- Structure de la table `MembreEvenement`
--

CREATE TABLE IF NOT EXISTS `MembreEvenement` (
                                                 `idEvenement` int(11) NOT NULL,
    `loginMembre` varchar(30) NOT NULL,
    PRIMARY KEY (`idEvenement`,`loginMembre`),
    KEY `loginMembre` (`loginMembre`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `MembreEvenement`
--

INSERT INTO `MembreEvenement` (`idEvenement`, `loginMembre`) VALUES
                                                                 (3, 'benazzouza'),
                                                                 (4, 'test03'),
                                                                 (5, 'benazzouza'),
                                                                 (5, 'test04'),
                                                                 (7, 'dupinn'),
                                                                 (11, 'benazzouza'),
                                                                 (11, 'bosskaine'),
                                                                 (11, 'test05'),
                                                                 (12, 'test12'),
                                                                 (13, 'test04'),
                                                                 (13, 'test05'),
                                                                 (13, 'test15'),
                                                                 (14, 'bosskaine'),
                                                                 (14, 'dupinn2'),
                                                                 (14, 'marzewskia'),
                                                                 (15, 'benazzouza'),
                                                                 (15, 'marzewskia');

-- --------------------------------------------------------

--
-- Structure de la table `ParticipantDepense`
--

CREATE TABLE IF NOT EXISTS `ParticipantDepense` (
                                                    `idDepense` int(11) NOT NULL,
    `loginParticipant` varchar(30) NOT NULL,
    PRIMARY KEY (`idDepense`,`loginParticipant`),
    KEY `loginParticipant` (`loginParticipant`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `ParticipantDepense`
--

INSERT INTO `ParticipantDepense` (`idDepense`, `loginParticipant`) VALUES
                                                                       (5, 'benazzouza'),
                                                                       (7, 'benazzouza'),
                                                                       (9, 'dupinn'),
                                                                       (10, 'test15'),
                                                                       (13, 'bosskaine'),
                                                                       (13, 'dupinn2'),
                                                                       (13, 'marzewskia'),
                                                                       (14, 'bosskaine'),
                                                                       (14, 'dupinn2'),
                                                                       (14, 'marzewskia'),
                                                                       (15, 'benazzouza'),
                                                                       (15, 'dupinn'),
                                                                       (15, 'marzewskia');

-- --------------------------------------------------------

--
-- Structure de la table `reinitialisation_mdp`
--

CREATE TABLE IF NOT EXISTS `reinitialisation_mdp` (
                                                      `email` varchar(255) NOT NULL,
    `token` varchar(128) NOT NULL,
    `date_expiration` datetime NOT NULL,
    PRIMARY KEY (`email`),
    UNIQUE KEY `token` (`token`),
    KEY `email` (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `reinitialisation_mdp`
--

INSERT INTO `reinitialisation_mdp` (`email`, `token`, `date_expiration`) VALUES
                                                                             ('antoni.marzewski@etu.umontpellier.fr', 'aBAaml8dPd-DNtPTK-IUf_', '2025-06-07 20:16:11'),
                                                                             ('ayman34mg@gmail.com', '_EjvxVSbDimW4e2rdsYp8y', '2025-06-08 10:17:12'),
                                                                             ('nathan.dupin@etu.umontpellier.fr', 'xDIBnufKz4K0vc36e5xO9Y', '2025-06-07 19:50:30'),
                                                                             ('test@gmail.com', 'sm-E-IWdr9uALBKk36jBVI', '2025-06-06 18:42:48');

-- --------------------------------------------------------

--
-- Structure de la table `Utilisateur`
--

CREATE TABLE IF NOT EXISTS `Utilisateur` (
                                             `loginUtilisateur` varchar(30) NOT NULL,
    `nomUtilisateur` varchar(30) DEFAULT NULL,
    `prenomUtilisateur` varchar(30) DEFAULT NULL,
    `emailUtilisateur` varchar(255) DEFAULT NULL,
    `mdpHacheUtilisateur` varchar(255) DEFAULT NULL,
    `email_verifie` tinyint(1) NOT NULL DEFAULT 0,
    `token_verification` varchar(255) DEFAULT NULL,
    `expirationTokenEmail` datetime DEFAULT NULL,
    PRIMARY KEY (`loginUtilisateur`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déchargement des données de la table `Utilisateur`
--

INSERT INTO `Utilisateur` (`loginUtilisateur`, `nomUtilisateur`, `prenomUtilisateur`, `emailUtilisateur`, `mdpHacheUtilisateur`, `email_verifie`, `token_verification`, `expirationTokenEmail`) VALUES
                                                                                                                                                                                                    ('benazzouza', 'benazzouz', 'ayman', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('bosskaine', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('dupinn', 'Dupin', 'Nathan', 'nathan.dupin@etu.umontpellier.fr', '5QcWU25xA5XriYkC4HzgVNeb747df570c2722a6ff20ac56cb6d710b6e9b9e57ba2e94c6d892655a73cea3b', 1, NULL, NULL),
                                                                                                                                                                                                    ('dupinn2', 'Dupin', 'Nathan', 'getrink975@gmail.com', '5QcWU25xA5XriYkC4HzgVNeb747df570c2722a6ff20ac56cb6d710b6e9b9e57ba2e94c6d892655a73cea3b', 1, NULL, NULL),
                                                                                                                                                                                                    ('lebretonr', 'Lebreton', 'Romain', 'lebreton@yopmail.com', '5QcWU25xA5XriYkC4HzgVNc6738a5f7d04af7d13d4847b55a5cb4d06c69801ac858ecf53a3a41d3e83e7d5', 0, 'EzQ6c36bsDFvriULJdVJKh', '2025-06-09 13:14:07'),
                                                                                                                                                                                                    ('marzewskia', 'Marzewski', 'Antoni', 'antoni.marzewski@etu.umontpellier.fr', '5QcWU25xA5XriYkC4HzgVN2fb772a652f6ee4cda0d8f79e1a3e3d3b3bf16aaa2b7ba5a6951d8283b5af1cb', 1, NULL, NULL),
                                                                                                                                                                                                    ('test01', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test03', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test04', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test05', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test06', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test07', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test08', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test09', 'test', 'test', 'ayman.benazzouz02@etu.umontpellier.fr', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test10', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test11', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test12', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVNa3543d7a19bb28cb88a09a093ae138105355d6c3a34e1b34a74cb884923226ba', 1, NULL, NULL),
                                                                                                                                                                                                    ('test13', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test14', 'test', 'test', 'test@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL),
                                                                                                                                                                                                    ('test15', 'test', 'test', 'ayman34mg@gmail.com', '5QcWU25xA5XriYkC4HzgVN52ec88df6988415fd8db03083ce21bb273b25115337e3f9bf9538d0b1ccbd3cf', 1, NULL, NULL);

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `Depense`
--
ALTER TABLE `Depense`
    ADD CONSTRAINT `Depense_ibfk_1` FOREIGN KEY (`idEvenement`) REFERENCES `Evenement` (`idEvenement`) ON DELETE CASCADE,
  ADD CONSTRAINT `Depense_ibfk_2` FOREIGN KEY (`loginPayeur`) REFERENCES `Utilisateur` (`loginUtilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `Evenement`
--
ALTER TABLE `Evenement`
    ADD CONSTRAINT `Evenement_ibfk_1` FOREIGN KEY (`loginProprietaire`) REFERENCES `Utilisateur` (`loginUtilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `MembreEvenement`
--
ALTER TABLE `MembreEvenement`
    ADD CONSTRAINT `MembreEvenement_ibfk_1` FOREIGN KEY (`idEvenement`) REFERENCES `Evenement` (`idEvenement`) ON DELETE CASCADE,
  ADD CONSTRAINT `MembreEvenement_ibfk_2` FOREIGN KEY (`loginMembre`) REFERENCES `Utilisateur` (`loginUtilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `ParticipantDepense`
--
ALTER TABLE `ParticipantDepense`
    ADD CONSTRAINT `ParticipantDepense_ibfk_1` FOREIGN KEY (`idDepense`) REFERENCES `Depense` (`idDepense`) ON DELETE CASCADE,
  ADD CONSTRAINT `ParticipantDepense_ibfk_2` FOREIGN KEY (`loginParticipant`) REFERENCES `Utilisateur` (`loginUtilisateur`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
