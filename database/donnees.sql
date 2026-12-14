-- Jeu de données de test minimal (à charger après schema.sql)

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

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
INSERT INTO adhesion_section (utilisateur_id, section_id, saison, statut, montant, date_inscription, date_traitement, traite_par_id)
 VALUES (4,1,'2026-2027','inscrit',100.00,'2026-09-10 18:00:00','2026-09-11 09:30:00',2);
INSERT INTO adhesion_groupe (adhesion_section_id, groupe_id) VALUES (1,1),(1,2);
INSERT INTO ligne_paiement (adhesion_association_id, montant, moyen, date_paiement) VALUES (1, 50.00, 'carte', '2026-09-12');
INSERT INTO ligne_paiement (adhesion_section_id, montant, moyen, date_paiement, enregistre_par_id) VALUES (1, 20.00, 'cheque', '2026-09-20', 2);
