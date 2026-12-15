-- Jeu de données de test (à charger après schema.sql)
--
-- Tous les comptes ont le même mot de passe : slv2026
--
--   Sophie  sophie@slv.fr    administratrice
--   Thomas  thomas@slv.fr    responsable du tennis de table et du football
--   Camille camille@slv.fr   encadrante à la danse, adhérente au judo
--   Marie   marie@mail.fr    adhérente au football, encadrante à la danse, responsable du tennis de table
--   Lucas   lucas@mail.fr    adhérent au judo, tout est payé
--   Jeanne  jeanne@mail.fr   inscrite sur le site, aucune adhésion
--   Paul    paul@slv.fr      responsable du judo et de la boxe, encadrant au judo et au football
--   Anna    anna@slv.fr      responsable de la danse, encadrante au tennis de table
--   Sam     sam@mail.fr      adhérent au tennis de table (payé en partie), désinscrit de la danse
--   Hugo    hugo@mail.fr     adhérent à la danse, certificat manquant, rien de payé
--   Inès    ines@mail.fr     mineure (responsable légale : Jeanne), inscrite au tennis de table, en attente à la danse
--   Léa     lea@mail.fr      refusée puis de nouveau en attente au tennis de table, adhérente au judo la saison passée

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- password_hash('slv2026', PASSWORD_DEFAULT)
SET @mdp = '$2y$12$FLazialKOexNcmm72416durcfm96MYEFNe9qhMP21Y7Rh.qalaaba';

INSERT INTO association (id, nom, tarif_adhesion) VALUES (1, 'SLV', 50.00);

INSERT INTO categorie (id, nom) VALUES
 (1, 'Sport de raquette'), (2, 'Danse'), (3, 'Sport de combat'), (4, 'Sport collectif'), (5, 'Musique');

-- Téléphones : plage 06 39 98 réservée aux numéros fictifs
INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, date_naissance, telephone, est_admin, responsable_legal_id) VALUES
 ( 1, 'Bernard', 'Sophie',  'sophie@slv.fr',  @mdp, '1985-04-12', '06 39 98 00 01', 1, NULL),
 ( 2, 'Girard',  'Thomas',  'thomas@slv.fr',  @mdp, '1990-09-03', '06 39 98 00 02', 0, NULL),
 ( 3, 'Laurent', 'Camille', 'camille@slv.fr', @mdp, '1992-01-20', '06 39 98 00 03', 0, NULL),
 ( 4, 'Martin',  'Lucas',   'lucas@mail.fr',  @mdp, '1998-03-14', '06 39 98 00 04', 0, NULL),
 ( 5, 'Dupont',  'Marie',   'marie@mail.fr',  @mdp, '1996-07-22', '06 39 98 00 05', 0, NULL),
 ( 6, 'Roux',    'Jeanne',  'jeanne@mail.fr', @mdp, '1984-11-08', '06 39 98 00 06', 0, NULL),
 ( 7, 'Durand',  'Paul',    'paul@slv.fr',    @mdp, '1979-02-17', '06 39 98 00 07', 0, NULL),
 ( 8, 'Petit',   'Anna',    'anna@slv.fr',    @mdp, '1988-05-30', '06 39 98 00 08', 0, NULL),
 ( 9, 'Leroy',   'Sam',     'sam@mail.fr',    @mdp, '2001-12-05', '06 39 98 00 09', 0, NULL),
 (10, 'Morel',   'Hugo',    'hugo@mail.fr',   @mdp, '1994-08-19', NULL,             0, NULL),
 (11, 'Roux',    'Inès',    'ines@mail.fr',   @mdp, '2012-06-02', NULL,             0, 6),
 (12, 'Roche',   'Léa',     'lea@mail.fr',    @mdp, '1999-10-27', '06 39 98 00 12', 0, NULL);

-- « Qi gong » n'est pas là : c'est Sophie qui la crée dans son scénario
-- Photos : fichiers de public/images/sections/ (voir sources.txt)
INSERT INTO section (id, association_id, categorie_id, nom, photo, description, montant_annuel, certificat_requis, actif, date_desactivation) VALUES
 (1, 1, 1, 'Tennis de table', 'tennis-de-table.jpg', 'Entraînements et matchs, du premier échange à la compétition. Raquettes prêtées pour débuter.', 100.00, 1, 1, NULL),
 (2, 1, 2, 'Danse de salon', 'danse-de-salon.jpg', 'Valse, tango et rock, seul ou à deux.',                                                        70.00, 1, 1, NULL),
 (3, 1, 3, 'Judo', 'judo.jpg', 'Cours pour les enfants et les adultes. Le kimono n''est pas fourni.',                         100.00, 1, 1, NULL),
 (4, 1, 4, 'Football', 'football.jpg', 'Un groupe loisir et un groupe compétition.',                                                   90.00, 1, 1, NULL),
 (5, 1, 3, 'Boxe', 'boxe.jpg', 'Boxe éducative, sans combat appuyé.',                                                          45.00, 1, 1, NULL),
 (6, 1, 5, 'Éveil musical', 'eveil-musical.jpg', 'Découverte des instruments pour les plus jeunes.',                                             55.00, 0, 0, '2026-07-01');

INSERT INTO affectation (utilisateur_id, section_id, role) VALUES
 (2, 1, 'responsable'), (5, 1, 'responsable'), (8, 1, 'encadrant'),
 (8, 2, 'responsable'), (3, 2, 'encadrant'),   (5, 2, 'encadrant'),
 (7, 3, 'responsable'), (7, 3, 'encadrant'),
 (2, 4, 'responsable'), (7, 4, 'encadrant'),
 (7, 5, 'responsable');

-- La boxe n'a aucun groupe : le formulaire ne doit pas en demander
INSERT INTO groupe (id, section_id, nom, jour, heure_debut, heure_fin, actif, date_desactivation) VALUES
 ( 1, 1, 'Débutant',      'mardi',    '18:00', '19:30', 1, NULL),
 ( 2, 1, 'Intermédiaire', 'jeudi',    '19:00', '20:30', 1, NULL),
 ( 3, 1, 'Expert',        'samedi',   '10:00', '12:00', 1, NULL),
 ( 4, 1, 'Loisir',        'mercredi', '14:00', '15:00', 0, '2026-07-01'),
 ( 5, 2, 'Valse',         'lundi',    '19:00', '20:00', 1, NULL),
 ( 6, 2, 'Tango',         'lundi',    '20:00', '21:00', 1, NULL),
 ( 7, 2, 'Rock',          'vendredi', '19:30', '21:00', 1, NULL),
 ( 8, 3, 'Enfants',       'mercredi', '15:00', '16:30', 1, NULL),
 ( 9, 3, 'Adultes',       'mercredi', '19:00', '20:30', 1, NULL),
 (10, 4, 'Loisir',        'dimanche', '10:00', '11:30', 1, NULL),
 (11, 4, 'Compétition',   'vendredi', '18:30', '20:30', 1, NULL);

INSERT INTO champ_formulaire (id, section_id, libelle, type, options, obligatoire, ordre) VALUES
 (1, 1, 'Niveau dans ce sport', 'liste',        'Débutant;Intermédiaire;Expert', 1, 1),
 (2, 1, 'Ancienne licence',     'piece_jointe', NULL,                            0, 2),
 (3, 4, 'Taille de maillot',    'liste',        'S;M;L;XL',                      1, 1),
 (4, 4, 'Téléphone d''urgence', 'telephone',    NULL,                            1, 2);

-- Les fichiers n'existent pas dans storage/ : seules les lignes servent de test.
-- Pas de certificat pour Hugo (adhérent à la danse) ni pour Jeanne (elle le dépose dans son scénario).
INSERT INTO certificat_medical (utilisateur_id, fichier, date_depot, date_validite) VALUES
 ( 3, 'certificats/camille.pdf', '2026-09-02', '2027-09-01'),
 ( 4, 'certificats/lucas.pdf',   '2026-09-01', '2027-08-31'),
 ( 5, 'certificats/marie.pdf',   '2026-09-04', '2027-09-03'),
 ( 9, 'certificats/sam.pdf',     '2026-09-05', '2027-09-04'),
 (11, 'certificats/ines.pdf',    '2026-09-12', '2027-09-11'),
 (12, 'certificats/lea.pdf',     '2026-09-18', '2027-09-17');

INSERT INTO adhesion_association (id, utilisateur_id, association_id, saison, montant, date_creation) VALUES
 (1,  4, 1, '2026-2027', 50.00, '2026-09-06 10:00:00'),
 (2,  3, 1, '2026-2027', 50.00, '2026-09-06 10:05:00'),
 (3,  5, 1, '2026-2027', 50.00, '2026-09-08 18:30:00'),
 (4,  9, 1, '2026-2027', 50.00, '2026-09-08 19:00:00'),
 (5, 11, 1, '2026-2027', 50.00, '2026-09-14 18:15:00'),
 (6, 10, 1, '2026-2027', 50.00, '2026-09-16 12:00:00'),
 (7, 12, 1, '2025-2026', 45.00, '2025-09-10 09:00:00');

INSERT INTO adhesion_section
 (id, utilisateur_id, section_id, saison, statut, montant, date_inscription, inscrit_par_id, date_traitement, traite_par_id, date_desinscription, desinscrit_par_id) VALUES
 -- Judo
 ( 1,  4, 3, '2026-2027', 'inscrit',    100.00, '2026-09-05 18:00:00', NULL, '2026-09-06 10:00:00', 7,    NULL, NULL),
 ( 2,  3, 3, '2026-2027', 'inscrit',    100.00, '2026-09-05 20:30:00', NULL, '2026-09-06 10:05:00', 7,    NULL, NULL),
 -- Football
 ( 3,  5, 4, '2026-2027', 'inscrit',     90.00, '2026-09-07 12:00:00', NULL, '2026-09-08 18:30:00', 2,    NULL, NULL),
 -- Danse : Sam s'est désinscrit, son paiement reste enregistré
 ( 4,  9, 2, '2026-2027', 'desinscrit',  70.00, '2026-09-07 17:00:00', NULL, '2026-09-08 19:00:00', 8,    '2026-10-15 19:30:00', 3),
 -- Tennis de table
 ( 5,  9, 1, '2026-2027', 'inscrit',    100.00, '2026-09-09 08:00:00', NULL, '2026-09-10 09:30:00', 2,    NULL, NULL),
 -- Refus, puis nouvelle demande dans la même saison : deux lignes
 ( 6, 12, 1, '2026-2027', 'refuse',     100.00, '2026-09-09 21:00:00', NULL, '2026-09-10 09:35:00', 2,    NULL, NULL),
 ( 7, 12, 1, '2026-2027', 'en_attente', 100.00, '2026-09-20 11:00:00', NULL, NULL,                  NULL, NULL, NULL),
 -- Inscrite par le responsable : acceptée directement
 ( 8, 11, 1, '2026-2027', 'inscrit',    100.00, '2026-09-14 18:15:00', 2,    '2026-09-14 18:15:00', 2,    NULL, NULL),
 -- Inscrits par l'encadrante : en attente jusqu'à l'accord de la responsable
 ( 9, 10, 2, '2026-2027', 'inscrit',     70.00, '2026-09-15 19:00:00', 3,    '2026-09-16 12:00:00', 8,    NULL, NULL),
 (10, 11, 2, '2026-2027', 'en_attente',  70.00, '2026-09-21 19:10:00', 3,    NULL,                  NULL, NULL, NULL),
 -- Saison passée, à renouveler
 (11, 12, 3, '2025-2026', 'inscrit',     95.00, '2025-09-09 18:00:00', NULL, '2025-09-10 09:00:00', 7,    NULL, NULL);

INSERT INTO adhesion_groupe (adhesion_section_id, groupe_id) VALUES
 (1, 9), (2, 9), (3, 10), (4, 5), (5, 1), (5, 2), (6, 3), (7, 1), (8, 1), (9, 5), (9, 6), (10, 7), (11, 9);

INSERT INTO reponse_champ (adhesion_section_id, champ_id, valeur) VALUES
 (3, 3, 'M'), (3, 4, '06 39 98 00 50'),
 (5, 1, 'Intermédiaire'), (6, 1, 'Expert'), (7, 1, 'Débutant'), (8, 1, 'Débutant');

-- enregistre_par_id est NULL pour la carte (simulée)
INSERT INTO ligne_paiement (adhesion_association_id, adhesion_section_id, montant, moyen, date_paiement, enregistre_par_id) VALUES
 -- Lucas : tout est payé
 (1, NULL,  50.00, 'carte',   '2026-09-06', NULL),
 (NULL, 1, 100.00, 'carte',   '2026-09-06', NULL),
 -- Camille : judo payé en deux fois
 (2, NULL,  50.00, 'carte',   '2026-09-07', NULL),
 (NULL, 2,  50.00, 'cheque',  '2026-09-09', 7),
 (NULL, 2,  50.00, 'especes', '2026-10-07', 7),
 -- Marie : football payé en partie (40 sur 90)
 (3, NULL,  50.00, 'carte',   '2026-09-09', NULL),
 (NULL, 3,  40.00, 'carte',   '2026-09-09', NULL),
 -- Sam : danse payée avant sa désinscription, tennis de table payé en partie (20 sur 100)
 (4, NULL,  50.00, 'cheque',  '2026-09-12', 2),
 (NULL, 4,  70.00, 'especes', '2026-09-14', 8),
 (NULL, 5,  20.00, 'carte',   '2026-09-20', NULL),
 -- Léa : saison passée, tout est payé
 (7, NULL,  45.00, 'carte',   '2025-09-10', NULL),
 (NULL, 11, 95.00, 'carte',   '2025-09-10', NULL);
