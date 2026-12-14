-- Base de données du site de gestion des adhésions SLV
-- SGBD : MariaDB 10.x (InnoDB, utf8mb4)
-- Règles : pas de DELETE (désactivation avec date), rôles par couple utilisateur/section,
-- le paiement ne conditionne pas le statut de membre.

CREATE DATABASE IF NOT EXISTS slv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE slv;

-- ---------------------------------------------------------------
-- Association (plusieurs associations possibles, pour le moment SLV)
-- ---------------------------------------------------------------
CREATE TABLE association (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom                VARCHAR(120) NOT NULL,
  tarif_adhesion     DECIMAL(8,2) NOT NULL DEFAULT 0,
  actif              TINYINT(1)   NOT NULL DEFAULT 1,
  date_desactivation DATE NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_association_nom (nom),
  CHECK (tarif_adhesion >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Utilisateur (un seul compte, les rôles sont dans affectation)
-- est_admin : administrateur global du site (aucun lien avec une association ou une section)
-- responsable_legal_id : pour un mineur
-- ---------------------------------------------------------------
CREATE TABLE utilisateur (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom                  VARCHAR(80)  NOT NULL,
  prenom               VARCHAR(80)  NOT NULL,
  email                VARCHAR(190) NOT NULL,
  mot_de_passe         VARCHAR(255) NOT NULL,           -- hash (password_hash)
  date_naissance       DATE NOT NULL,
  telephone            VARCHAR(20)  NULL,
  adresse              VARCHAR(255) NULL,
  photo                VARCHAR(255) NULL,
  est_admin            TINYINT(1)   NOT NULL DEFAULT 0,
  responsable_legal_id INT UNSIGNED NULL,
  actif                TINYINT(1)   NOT NULL DEFAULT 1,
  date_desactivation   DATE NULL,
  date_creation        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_utilisateur_email (email),
  CONSTRAINT fk_utilisateur_resp_legal FOREIGN KEY (responsable_legal_id) REFERENCES utilisateur (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Catégorie et section
-- Chaque section est rattachée à UNE association (clé étrangère, pas de pivot)
-- ---------------------------------------------------------------
CREATE TABLE categorie (
  id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(80) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categorie_nom (nom)
) ENGINE=InnoDB;

CREATE TABLE section (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  association_id     INT UNSIGNED NOT NULL,
  categorie_id       INT UNSIGNED NULL,
  nom                VARCHAR(120) NOT NULL,
  description        TEXT NULL,
  photo              VARCHAR(255) NULL,
  montant_annuel     DECIMAL(8,2) NOT NULL DEFAULT 0,
  certificat_requis  TINYINT(1)   NOT NULL DEFAULT 0,
  actif              TINYINT(1)   NOT NULL DEFAULT 1,
  date_desactivation DATE NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_section_asso_nom (association_id, nom),
  CONSTRAINT fk_section_association FOREIGN KEY (association_id) REFERENCES association (id),
  CONSTRAINT fk_section_categorie   FOREIGN KEY (categorie_id)   REFERENCES categorie (id),
  CHECK (montant_annuel >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Affectation : rôle d'une personne dans une section (encadrant ou responsable)
-- Le rôle d'adhérent n'est pas ici : il vient d'une adhésion acceptée
-- ---------------------------------------------------------------
CREATE TABLE affectation (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id INT UNSIGNED NOT NULL,
  section_id     INT UNSIGNED NOT NULL,
  role           ENUM('encadrant','responsable') NOT NULL,
  actif          TINYINT(1) NOT NULL DEFAULT 1,
  date_fin       DATE NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_affectation (utilisateur_id, section_id, role),
  CONSTRAINT fk_affectation_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id),
  CONSTRAINT fk_affectation_section     FOREIGN KEY (section_id)     REFERENCES section (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Groupes d'une section (Débutant, Intermédiaire, Expert...)
-- ---------------------------------------------------------------
CREATE TABLE groupe (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  section_id         INT UNSIGNED NOT NULL,
  nom                VARCHAR(80) NOT NULL,
  jour               ENUM('lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche') NULL,
  heure_debut        TIME NULL,
  heure_fin          TIME NULL,
  actif              TINYINT(1) NOT NULL DEFAULT 1,
  date_desactivation DATE NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_groupe_section_nom (section_id, nom),
  CONSTRAINT fk_groupe_section FOREIGN KEY (section_id) REFERENCES section (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Formulaire paramétrable : champs spécifiques à une section
-- (les champs généraux nom, prénom, email, date de naissance sont dans utilisateur)
-- ---------------------------------------------------------------
CREATE TABLE champ_formulaire (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  section_id  INT UNSIGNED NOT NULL,
  libelle     VARCHAR(120) NOT NULL,
  type        ENUM('texte','liste','date','adresse','telephone','piece_jointe','photo') NOT NULL,
  options     VARCHAR(500) NULL,                 -- valeurs d'une boîte déroulante, séparées par ;
  obligatoire TINYINT(1) NOT NULL DEFAULT 0,
  ordre       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  actif       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  CONSTRAINT fk_champ_section FOREIGN KEY (section_id) REFERENCES section (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Certificat médical (déposé depuis le profil)
-- ---------------------------------------------------------------
CREATE TABLE certificat_medical (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id INT UNSIGNED NOT NULL,
  fichier        VARCHAR(255) NOT NULL,
  date_depot     DATE NOT NULL,
  date_validite  DATE NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_certificat_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Adhésion à l'association (payée seulement si la personne s'inscrit à une section)
-- ---------------------------------------------------------------
CREATE TABLE adhesion_association (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id INT UNSIGNED NOT NULL,
  association_id INT UNSIGNED NOT NULL,
  saison         VARCHAR(9) NOT NULL,            -- ex : 2026-2027
  montant        DECIMAL(8,2) NOT NULL,          -- tarif au moment de l'adhésion
  date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_adh_asso (utilisateur_id, association_id, saison),
  CONSTRAINT fk_adhasso_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id),
  CONSTRAINT fk_adhasso_association FOREIGN KEY (association_id) REFERENCES association (id),
  CHECK (montant >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Adhésion à une section : on est membre dès l'envoi du formulaire (statut « inscrit »),
-- sans validation. Le responsable ou l'encadrant peut inscrire ou désinscrire.
-- Pas de suppression : la désinscription garde l'historique et les paiements.
-- (le paiement n'intervient pas dans le statut)
-- ---------------------------------------------------------------
CREATE TABLE adhesion_section (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id INT UNSIGNED NOT NULL,
  section_id     INT UNSIGNED NOT NULL,
  saison         VARCHAR(9) NOT NULL,
  statut         ENUM('inscrit','desinscrit') NOT NULL DEFAULT 'inscrit',
  montant        DECIMAL(8,2) NOT NULL,          -- montant de la section au moment de l'inscription
  date_inscription    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  inscrit_par_id      INT UNSIGNED NULL,         -- NULL = la personne s'est inscrite elle-même
  date_desinscription DATETIME NULL,
  desinscrit_par_id   INT UNSIGNED NULL,         -- responsable ou encadrant (ou la personne elle-même)
  PRIMARY KEY (id),
  UNIQUE KEY uq_adh_section (utilisateur_id, section_id, saison),
  CONSTRAINT fk_adhsec_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id),
  CONSTRAINT fk_adhsec_section     FOREIGN KEY (section_id)     REFERENCES section (id),
  CONSTRAINT fk_adhsec_inscrit_par    FOREIGN KEY (inscrit_par_id)    REFERENCES utilisateur (id),
  CONSTRAINT fk_adhsec_desinscrit_par FOREIGN KEY (desinscrit_par_id) REFERENCES utilisateur (id),
  CHECK (montant >= 0)
) ENGINE=InnoDB;

-- Table pivot : groupes choisis dans le formulaire (plusieurs possibles)
CREATE TABLE adhesion_groupe (
  adhesion_section_id INT UNSIGNED NOT NULL,
  groupe_id           INT UNSIGNED NOT NULL,
  PRIMARY KEY (adhesion_section_id, groupe_id),
  CONSTRAINT fk_adhgrp_adhesion FOREIGN KEY (adhesion_section_id) REFERENCES adhesion_section (id),
  CONSTRAINT fk_adhgrp_groupe   FOREIGN KEY (groupe_id)           REFERENCES groupe (id)
) ENGINE=InnoDB;

-- Réponses aux champs spécifiques du formulaire
CREATE TABLE reponse_champ (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  adhesion_section_id INT UNSIGNED NOT NULL,
  champ_id            INT UNSIGNED NOT NULL,
  valeur              TEXT NULL,                  -- texte ou chemin du fichier
  PRIMARY KEY (id),
  UNIQUE KEY uq_reponse (adhesion_section_id, champ_id),
  CONSTRAINT fk_rep_adhesion FOREIGN KEY (adhesion_section_id) REFERENCES adhesion_section (id),
  CONSTRAINT fk_rep_champ    FOREIGN KEY (champ_id)            REFERENCES champ_formulaire (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Lignes de paiement : une personne peut payer en plusieurs fois (20 puis 50 puis 80...)
-- Une ligne concerne soit une adhésion à une section, soit l'adhésion à l'association
-- Reste à payer = montant de l'adhésion - somme des lignes
-- ---------------------------------------------------------------
CREATE TABLE ligne_paiement (
  id                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  adhesion_section_id     INT UNSIGNED NULL,
  adhesion_association_id INT UNSIGNED NULL,
  montant                 DECIMAL(8,2) NOT NULL,
  moyen                   ENUM('carte','cheque','especes') NOT NULL,
  date_paiement           DATE NOT NULL,
  enregistre_par_id       INT UNSIGNED NULL,      -- NULL si paiement par carte simulé
  PRIMARY KEY (id),
  CONSTRAINT fk_lp_adhsec   FOREIGN KEY (adhesion_section_id)     REFERENCES adhesion_section (id),
  CONSTRAINT fk_lp_adhasso  FOREIGN KEY (adhesion_association_id) REFERENCES adhesion_association (id),
  CONSTRAINT fk_lp_saisie   FOREIGN KEY (enregistre_par_id)       REFERENCES utilisateur (id),
  CHECK (montant > 0),
  CHECK ((adhesion_section_id IS NULL) <> (adhesion_association_id IS NULL))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Vues utiles : reste à payer
-- ---------------------------------------------------------------
CREATE VIEW v_reste_section AS
SELECT a.id AS adhesion_section_id, a.utilisateur_id, a.section_id, a.statut,
       a.montant AS total,
       COALESCE(SUM(p.montant),0) AS paye,
       a.montant - COALESCE(SUM(p.montant),0) AS reste
FROM adhesion_section a
LEFT JOIN ligne_paiement p ON p.adhesion_section_id = a.id
GROUP BY a.id;

CREATE VIEW v_reste_association AS
SELECT a.id AS adhesion_association_id, a.utilisateur_id, a.association_id,
       a.montant AS total,
       COALESCE(SUM(p.montant),0) AS paye,
       a.montant - COALESCE(SUM(p.montant),0) AS reste
FROM adhesion_association a
LEFT JOIN ligne_paiement p ON p.adhesion_association_id = a.id
GROUP BY a.id;

-- ---------------------------------------------------------------
-- Jeu de données de test minimal
-- ---------------------------------------------------------------
INSERT INTO association (nom, tarif_adhesion) VALUES ('SLV', 50.00);
INSERT INTO categorie (nom) VALUES ('Sport de raquette'), ('Danse');
INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, date_naissance, est_admin) VALUES
 ('Bernard','Sophie','sophie@slv.fr','hash',  '1985-04-12', 1),
 ('Girard','Thomas','thomas@slv.fr','hash',   '1990-09-03', 0),
 ('Laurent','Camille','camille@slv.fr','hash','1992-01-20', 0),
 ('Martin','Lucas','lucas@mail.fr','hash',    '1998-03-14', 0);
INSERT INTO section (association_id, categorie_id, nom, montant_annuel, certificat_requis) VALUES
 (1, 1, 'Tennis de table', 100.00, 1),
 (1, 2, 'Danse de salon',   70.00, 1);
INSERT INTO affectation (utilisateur_id, section_id, role) VALUES (2,1,'responsable'), (3,2,'encadrant');
INSERT INTO groupe (section_id, nom, jour, heure_debut, heure_fin) VALUES
 (1,'Débutant','mardi','18:00','19:30'), (1,'Intermédiaire','jeudi','19:00','20:30'), (1,'Expert','samedi','10:00','12:00');
INSERT INTO adhesion_association (utilisateur_id, association_id, saison, montant) VALUES (4,1,'2026-2027',50.00);
INSERT INTO adhesion_section (utilisateur_id, section_id, saison, statut, montant, inscrit_par_id)
 VALUES (4,1,'2026-2027','inscrit',100.00, NULL);
INSERT INTO adhesion_groupe (adhesion_section_id, groupe_id) VALUES (1,1),(1,2);
INSERT INTO ligne_paiement (adhesion_association_id, montant, moyen, date_paiement) VALUES (1, 50.00, 'carte', '2026-09-12');
INSERT INTO ligne_paiement (adhesion_section_id, montant, moyen, date_paiement, enregistre_par_id) VALUES (1, 20.00, 'cheque', '2026-09-20', 2);
