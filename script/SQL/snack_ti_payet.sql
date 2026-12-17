-- ============================================================
-- Snack Ti Payet — base de données
-- Modèle : docs/07-modelisation.md
-- Compatible MariaDB 10.4 (XAMPP) et MySQL / MariaDB (InfinityFree).
--
-- Import dans phpMyAdmin : onglet « Importer », choisir ce fichier, « Exécuter ».
-- Avant l'import, sélectionnez la base à gauche dans phpMyAdmin.
-- Sur InfinityFree, la base est créée dans le panneau de l'hébergeur (nom imposé,
-- ex. if0_12345678_snack) : le script ne crée pas de base, il crée seulement les tables.
--
-- Attention : relancer ce script efface toutes les données existantes.
-- ============================================================


SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `ligne_commande`;
DROP TABLE IF EXISTS `commande`;
DROP TABLE IF EXISTS `repas_allergene`;
DROP TABLE IF EXISTS `option_repas`;
DROP TABLE IF EXISTS `allergene`;
DROP TABLE IF EXISTS `repas`;
DROP TABLE IF EXISTS `administrateur`;
DROP TABLE IF EXISTS `tentative_connexion`;
DROP TABLE IF EXISTS `envoi_commande`;

SET FOREIGN_KEY_CHECKS = 1;


-- ------------------------------------------------------------
-- Repas : catalogue des fiches réutilisables
-- Affiche_Carte = 1 : le repas fait partie de la carte du jour
-- Disponible = 0    : le repas reste affiché mais ne peut plus être commandé
-- ------------------------------------------------------------
CREATE TABLE `repas` (
  `ID_Repas` int NOT NULL AUTO_INCREMENT,
  `Nom_Repas` varchar(60) NOT NULL,
  `Description` varchar(255) DEFAULT NULL,
  `Prix` decimal(5,2) NOT NULL,
  `Image` varchar(255) DEFAULT NULL,
  `Disponible` tinyint(1) NOT NULL DEFAULT 1,
  `Affiche_Carte` tinyint(1) NOT NULL DEFAULT 0,
  `Date_Creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Repas`),
  KEY `Affiche_Carte` (`Affiche_Carte`),
  CONSTRAINT `repas_prix_positif` CHECK (`Prix` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Options d'un repas (ex. « Sans piment »)
-- ------------------------------------------------------------
CREATE TABLE `option_repas` (
  `ID_Option` int NOT NULL AUTO_INCREMENT,
  `ID_Repas` int NOT NULL,
  `Nom_Option` varchar(60) NOT NULL,
  PRIMARY KEY (`ID_Option`),
  KEY `ID_Repas` (`ID_Repas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Allergènes
-- ------------------------------------------------------------
CREATE TABLE `allergene` (
  `ID_Allergene` int NOT NULL AUTO_INCREMENT,
  `Nom_Allergene` varchar(50) NOT NULL,
  PRIMARY KEY (`ID_Allergene`),
  UNIQUE KEY `Nom_Allergene` (`Nom_Allergene`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Liaison repas <-> allergènes
-- ------------------------------------------------------------
CREATE TABLE `repas_allergene` (
  `ID_Repas` int NOT NULL,
  `ID_Allergene` int NOT NULL,
  PRIMARY KEY (`ID_Repas`, `ID_Allergene`),
  KEY `ID_Allergene` (`ID_Allergene`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Commandes (pas de compte client : coordonnées dans la commande)
-- Les commandes de plus de 30 jours sont supprimées par l'application.
-- ------------------------------------------------------------
CREATE TABLE `commande` (
  `ID_Commande` int NOT NULL AUTO_INCREMENT,
  `Nom_Client` varchar(50) NOT NULL,
  `Prenom_Client` varchar(50) NOT NULL,
  `Telephone` varchar(20) NOT NULL,
  `Creneau` enum('midi','soir') NOT NULL,
  `Statut` enum('a_preparer','retiree','non_retiree') NOT NULL DEFAULT 'a_preparer',
  `Total` decimal(6,2) NOT NULL,
  `Date_Commande` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Commande`),
  KEY `Date_Commande` (`Date_Commande`),
  CONSTRAINT `commande_total_positif` CHECK (`Total` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Lignes de commande
-- Nom_Repas et Prix_Unitaire sont copiés au moment de la commande.
-- ------------------------------------------------------------
CREATE TABLE `ligne_commande` (
  `ID_Ligne` int NOT NULL AUTO_INCREMENT,
  `ID_Commande` int NOT NULL,
  `ID_Repas` int DEFAULT NULL,
  `Nom_Repas` varchar(60) NOT NULL,
  `Prix_Unitaire` decimal(5,2) NOT NULL,
  `Quantite` tinyint unsigned NOT NULL,
  `Option_Choisie` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`ID_Ligne`),
  KEY `ID_Commande` (`ID_Commande`),
  KEY `ID_Repas` (`ID_Repas`),
  CONSTRAINT `ligne_quantite_positive` CHECK (`Quantite` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Administrateur (le gérant)
-- ------------------------------------------------------------
CREATE TABLE `administrateur` (
  `ID_Administrateur` int NOT NULL AUTO_INCREMENT,
  `Identifiant` varchar(50) NOT NULL,
  `Mot_De_Passe` varchar(255) NOT NULL,
  PRIMARY KEY (`ID_Administrateur`),
  UNIQUE KEY `Identifiant` (`Identifiant`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Commandes envoyées par adresse IP, pour limiter les abus
-- (6 commandes en 15 minutes au maximum ; effacées après un jour)
-- ------------------------------------------------------------
CREATE TABLE `envoi_commande` (
  `ID_Envoi` int NOT NULL AUTO_INCREMENT,
  `Adresse_IP` varchar(45) NOT NULL,
  `Date_Envoi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Envoi`),
  KEY `Adresse_IP_Date` (`Adresse_IP`, `Date_Envoi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Mots de passe faux, pour bloquer les essais répétés
-- ------------------------------------------------------------
CREATE TABLE `tentative_connexion` (
  `ID_Tentative` int NOT NULL AUTO_INCREMENT,
  `Adresse_IP` varchar(45) NOT NULL,
  `Date_Tentative` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Tentative`),
  KEY `Adresse_IP_Date` (`Adresse_IP`, `Date_Tentative`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Clés étrangères
-- ------------------------------------------------------------
ALTER TABLE `option_repas`
  ADD CONSTRAINT `option_repas_ibfk_1` FOREIGN KEY (`ID_Repas`) REFERENCES `repas` (`ID_Repas`) ON DELETE CASCADE ON UPDATE CASCADE;

-- RESTRICT : un allergène utilisé dans un repas ne peut pas être supprimé
ALTER TABLE `repas_allergene`
  ADD CONSTRAINT `repas_allergene_ibfk_1` FOREIGN KEY (`ID_Repas`) REFERENCES `repas` (`ID_Repas`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `repas_allergene_ibfk_2` FOREIGN KEY (`ID_Allergene`) REFERENCES `allergene` (`ID_Allergene`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `ligne_commande`
  ADD CONSTRAINT `ligne_commande_ibfk_1` FOREIGN KEY (`ID_Commande`) REFERENCES `commande` (`ID_Commande`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `ligne_commande_ibfk_2` FOREIGN KEY (`ID_Repas`) REFERENCES `repas` (`ID_Repas`) ON DELETE SET NULL ON UPDATE CASCADE;


-- ============================================================
-- Données de départ
-- ============================================================

-- Les 14 allergènes à déclarer (règlement européen INCO)
INSERT INTO `allergene` (`Nom_Allergene`) VALUES
  ('Gluten'), ('Crustacés'), ('Œufs'), ('Poissons'), ('Arachides'), ('Soja'), ('Lait'),
  ('Fruits à coque'), ('Céleri'), ('Moutarde'), ('Sésame'), ('Sulfites'), ('Lupin'), ('Mollusques');

-- Repas d'exemple (photos du projet). Prix, descriptions et allergènes à faire valider par le gérant.
INSERT INTO `repas` (`ID_Repas`, `Nom_Repas`, `Description`, `Prix`, `Image`, `Disponible`, `Affiche_Carte`) VALUES
  (1, 'Cari camarons', 'Camarons mijotés dans un cari au curcuma, riz blanc et grains.', 11.00, 'images/repas/cari-camarons.webp', 1, 1),
  (2, 'Rougail saucisse', 'Saucisses fumées en rougail tomate, riz blanc et grains.', 9.00, 'images/repas/rougail-saucisse.webp', 1, 1),
  (3, 'Cari crevettes', 'Crevettes en cari, riz blanc et rougail.', 10.50, 'images/repas/cari-crevettes.webp', 0, 1),
  (4, 'Poulet persillade', 'Escalope de poulet à la persillade et lasagnes.', 9.50, 'images/repas/poulet-persillade.webp', 1, 0),
  (5, 'Quiche & salade', 'Part de quiche maison et salade verte.', 8.50, 'images/repas/quiche-salade.webp', 1, 0);

INSERT INTO `option_repas` (`ID_Repas`, `Nom_Option`) VALUES
  (1, 'Avec piment'), (1, 'Sans piment'),
  (2, 'Avec piment'), (2, 'Sans piment'),
  (3, 'Avec piment'), (3, 'Sans piment');

-- Exemples : 2 = Crustacés, 1 = Gluten, 3 = Œufs, 7 = Lait, 12 = Sulfites
INSERT INTO `repas_allergene` (`ID_Repas`, `ID_Allergene`) VALUES
  (1, 2),
  (2, 12),
  (3, 2),
  (4, 1), (4, 3), (4, 7),
  (5, 1), (5, 3), (5, 7);

-- Compte du gérant, pour le développement en local uniquement.
-- Identifiant : gerant / mot de passe provisoire : ChangezMoi974!
-- À changer avant la mise en ligne (nouveau hachage avec password_hash en PHP).
INSERT INTO `administrateur` (`Identifiant`, `Mot_De_Passe`) VALUES
  ('gerant', '$2y$12$sbI7K2I5Bnx3hvOkbGRn3OgXnInAgMswyJP7BTXD9/sONSF7fXm8i');

-- Deux commandes du jour, pour tester la page « Commandes du jour »
INSERT INTO `commande` (`ID_Commande`, `Nom_Client`, `Prenom_Client`, `Telephone`, `Creneau`, `Statut`, `Total`, `Date_Commande`) VALUES
  (1, 'Hoarau', 'Jean-Charles', '0692 12 34 56', 'midi', 'a_preparer', 31.00, NOW()),
  (2, 'Grondin', 'Mylène', '0693 65 43 21', 'midi', 'retiree', 9.00, NOW());

INSERT INTO `ligne_commande` (`ID_Commande`, `ID_Repas`, `Nom_Repas`, `Prix_Unitaire`, `Quantite`, `Option_Choisie`) VALUES
  (1, 1, 'Cari camarons', 11.00, 2, 'Sans piment'),
  (1, 2, 'Rougail saucisse', 9.00, 1, 'Avec piment'),
  (2, 2, 'Rougail saucisse', 9.00, 1, 'Sans piment');
