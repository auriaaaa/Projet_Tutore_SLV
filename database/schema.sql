-- Base de données du site de gestion des adhésions SLV
-- SGBD : MariaDB 10.x (InnoDB, utf8mb4)
-- Règles : pas de DELETE (désactivation avec date), rôles par couple utilisateur/section,
-- le paiement ne conditionne pas le statut de membre.

-- Ce fichier est chargé dans la base « slv » (site) et dans « slv_test » (tests Pest).
-- Les données de test sont dans donnees.sql.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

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
-- Adhésion à une section : l'envoi du formulaire crée une demande « en_attente ».
--   en_attente : formulaire envoyé, la personne n'est pas encore adhérente
--   inscrit    : le responsable a accepté la demande, la personne est adhérente
--   refuse     : le responsable a refusé la demande, la personne peut en refaire une
--   desinscrit : le responsable ou l'encadrant a mis fin à l'adhésion
-- Une personne inscrite par un responsable est acceptée directement (« inscrit ») ;
-- inscrite par un encadrant, elle reste « en_attente ».
-- Pas de suppression : la désinscription garde l'historique et les paiements.
-- (le paiement n'intervient pas dans le statut)
-- Chaque changement de statut a sa date :
--   date_inscription (envoi), date_traitement (acceptation ou refus), date_desinscription
-- Refaire une demande après un refus ou une désinscription crée une NOUVELLE ligne :
-- l'ancienne garde son statut et ses dates.
-- ---------------------------------------------------------------
CREATE TABLE adhesion_section (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id INT UNSIGNED NOT NULL,
  section_id     INT UNSIGNED NOT NULL,
  saison         VARCHAR(9) NOT NULL,
  statut         ENUM('en_attente','inscrit','refuse','desinscrit') NOT NULL DEFAULT 'en_attente',
  montant        DECIMAL(8,2) NOT NULL,          -- montant de la section au moment de l'inscription
  date_inscription    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  inscrit_par_id      INT UNSIGNED NULL,         -- NULL = la personne s'est inscrite elle-même
  date_traitement     DATETIME NULL,             -- acceptation ou refus (NULL tant que la demande est en attente)
  traite_par_id       INT UNSIGNED NULL,         -- responsable (ou administrateur) qui a accepté ou refusé
  date_desinscription DATETIME NULL,
  desinscrit_par_id   INT UNSIGNED NULL,         -- responsable ou encadrant (ou la personne elle-même)
  -- Calculée par MariaDB, ne jamais l'écrire : 1 si la demande est en attente ou acceptée, sinon NULL.
  -- Une clé unique ignore les NULL : plusieurs refus possibles, mais une seule adhésion en cours.
  en_cours            TINYINT(1) AS (IF(statut IN ('en_attente','inscrit'), 1, NULL)) PERSISTENT,
  PRIMARY KEY (id),
  UNIQUE KEY uq_adh_section_en_cours (utilisateur_id, section_id, saison, en_cours),
  CONSTRAINT fk_adhsec_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id),
  CONSTRAINT fk_adhsec_section     FOREIGN KEY (section_id)     REFERENCES section (id),
  CONSTRAINT fk_adhsec_inscrit_par    FOREIGN KEY (inscrit_par_id)    REFERENCES utilisateur (id),
  CONSTRAINT fk_adhsec_traite_par     FOREIGN KEY (traite_par_id)     REFERENCES utilisateur (id),
  CONSTRAINT fk_adhsec_desinscrit_par FOREIGN KEY (desinscrit_par_id) REFERENCES utilisateur (id),
  CHECK (montant >= 0),
  -- Pas de changement de statut sans sa date
  CONSTRAINT ck_adhsec_date_traitement     CHECK ((statut = 'en_attente') = (date_traitement IS NULL)),
  CONSTRAINT ck_adhsec_date_desinscription CHECK ((statut = 'desinscrit') = (date_desinscription IS NOT NULL))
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
