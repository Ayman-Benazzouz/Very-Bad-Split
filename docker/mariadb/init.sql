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

-----------------------------------------------------------

--
-- Table structure for table `Depense`
--

CREATE TABLE `Depense` (
                           `idDepense` int(11) NOT NULL,
                           `idEvenement` int(11) DEFAULT NULL,
                           `titreDepense` varchar(50) DEFAULT NULL,
                           `dateDepense` datetime DEFAULT NULL,
                           `montantDepense` float DEFAULT NULL,
                           `loginPayeur` varchar(30) DEFAULT NULL,
                           `devise` varchar(10) NOT NULL,
                           `montantDevise` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `Evenement`
--

CREATE TABLE `Evenement` (
                             `idEvenement` int(11) NOT NULL,
                             `loginProprietaire` varchar(30) DEFAULT NULL,
                             `codeSecretEvenement` varchar(255) DEFAULT NULL,
                             `titreEvenement` varchar(50) DEFAULT NULL,
                             `dateEvenement` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `MembreEvenement`
--

CREATE TABLE `MembreEvenement` (
                                   `idEvenement` int(11) NOT NULL,
                                   `loginMembre` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `ParticipantDepense`
--

CREATE TABLE `ParticipantDepense` (
                                      `idDepense` int(11) NOT NULL,
                                      `loginParticipant` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `reinitialisation_mdp`
--

CREATE TABLE `reinitialisation_mdp` (
                                        `email` varchar(255) NOT NULL,
                                        `token` varchar(128) NOT NULL,
                                        `date_expiration` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `Utilisateur`
--

CREATE TABLE `Utilisateur` (
                               `loginUtilisateur` varchar(30) NOT NULL,
                               `nomUtilisateur` varchar(30) DEFAULT NULL,
                               `prenomUtilisateur` varchar(30) DEFAULT NULL,
                               `emailUtilisateur` varchar(255) DEFAULT NULL,
                               `mdpHacheUtilisateur` varchar(255) DEFAULT NULL,
                               `email_verifie` tinyint(1) NOT NULL DEFAULT 0,
                               `token_verification` varchar(255) DEFAULT NULL,
                               `expirationTokenEmail` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `Depense`
--
ALTER TABLE `Depense`
    ADD PRIMARY KEY (`idDepense`),
  ADD KEY `idEvenement` (`idEvenement`),
  ADD KEY `loginPayeur` (`loginPayeur`);

--
-- Indexes for table `Evenement`
--
ALTER TABLE `Evenement`
    ADD PRIMARY KEY (`idEvenement`),
  ADD KEY `loginProprietaire` (`loginProprietaire`);

--
-- Indexes for table `MembreEvenement`
--
ALTER TABLE `MembreEvenement`
    ADD PRIMARY KEY (`idEvenement`,`loginMembre`),
  ADD KEY `loginMembre` (`loginMembre`);

--
-- Indexes for table `ParticipantDepense`
--
ALTER TABLE `ParticipantDepense`
    ADD PRIMARY KEY (`idDepense`,`loginParticipant`),
  ADD KEY `loginParticipant` (`loginParticipant`);

--
-- Indexes for table `reinitialisation_mdp`
--
ALTER TABLE `reinitialisation_mdp`
    ADD PRIMARY KEY (`email`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `Utilisateur`
--
ALTER TABLE `Utilisateur`
    ADD PRIMARY KEY (`loginUtilisateur`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `Depense`
--
ALTER TABLE `Depense`
    ADD CONSTRAINT `Depense_ibfk_1` FOREIGN KEY (`idEvenement`) REFERENCES `Evenement` (`idEvenement`) ON DELETE CASCADE,
  ADD CONSTRAINT `Depense_ibfk_2` FOREIGN KEY (`loginPayeur`) REFERENCES `Utilisateur` (`loginUtilisateur`) ON DELETE CASCADE;

--
-- Constraints for table `Evenement`
--
ALTER TABLE `Evenement`
    ADD CONSTRAINT `Evenement_ibfk_1` FOREIGN KEY (`loginProprietaire`) REFERENCES `Utilisateur` (`loginUtilisateur`) ON DELETE CASCADE;

--
-- Constraints for table `MembreEvenement`
--
ALTER TABLE `MembreEvenement`
    ADD CONSTRAINT `MembreEvenement_ibfk_1` FOREIGN KEY (`idEvenement`) REFERENCES `Evenement` (`idEvenement`) ON DELETE CASCADE,
  ADD CONSTRAINT `MembreEvenement_ibfk_2` FOREIGN KEY (`loginMembre`) REFERENCES `Utilisateur` (`loginUtilisateur`) ON DELETE CASCADE;

--
-- Constraints for table `ParticipantDepense`
--
ALTER TABLE `ParticipantDepense`
    ADD CONSTRAINT `ParticipantDepense_ibfk_1` FOREIGN KEY (`idDepense`) REFERENCES `Depense` (`idDepense`) ON DELETE CASCADE,
  ADD CONSTRAINT `ParticipantDepense_ibfk_2` FOREIGN KEY (`loginParticipant`) REFERENCES `Utilisateur` (`loginUtilisateur`) ON DELETE CASCADE;

--
-- Dumping data for table `Utilisateur`
--

INSERT INTO `Utilisateur` (`loginUtilisateur`, `nomUtilisateur`, `prenomUtilisateur`, `emailUtilisateur`, `mdpHacheUtilisateur`, `email_verifie`, `token_verification`, `expirationTokenEmail`) VALUES
    ('lebretonr', 'Lebreton', 'Romain', 'lebreton@yopmail.com', '5QcWU25xA5XriYkC4HzgVNc6738a5f7d04af7d13d4847b55a5cb4d06c69801ac858ecf53a3a41d3e83e7d5', 1, NULL, NULL);

--
-- Dumping data for table `Evenement`
--

INSERT INTO `Evenement` (`idEvenement`, `loginProprietaire`, `codeSecretEvenement`, `titreEvenement`, `dateEvenement`) VALUES
    (1, 'lebretonr', 'YHCX2ZEen7G4YI8ozCOcUZmke5i26_wB', 'test', '2025-06-07 10:48:37');

--
-- Dumping data for table `MembreEvenement`
--

INSERT INTO `MembreEvenement` (`idEvenement`, `loginMembre`) VALUES
    (1, 'lebretonr');

--
-- Dumping data for table `Depense`
--

INSERT INTO `Depense` (`idDepense`, `idEvenement`, `titreDepense`, `dateDepense`, `montantDepense`, `loginPayeur`, `devise`, `montantDevise`) VALUES
    (1, 1, 'test', '2025-06-07 10:52:38', 10, 'lebretonr', 'EUR', 30);

--
-- Dumping data for table `ParticipantDepense`
--

INSERT INTO `ParticipantDepense` (`idDepense`, `loginParticipant`) VALUES
    (1, 'lebretonr');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
