-- Objet Projet : création de la table projects et rattachement des tâches à un projet.
--   1. table projects
--   2. colonne tasks.project_id (une tâche appartient à un projet, ou à aucun)
--   3. les 25 tâches existantes vont dans le projet n°1 "Gestionnaire de tâches"
--   4. jeu d'essai : 2 nouveaux projets avec 10 tâches chacun
-- À exécuter UNE seule fois, après 03_dates_debut_existantes.sql.

SET NAMES utf8mb4;

-- ---- 1. table des projets ----
CREATE TABLE projects (
    id INT(11) NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ---- 2. lien tâche -> projet ----
-- ON DELETE SET NULL : si on supprime un projet, ses tâches restent (sans projet)
ALTER TABLE tasks
    ADD COLUMN project_id INT(11) DEFAULT NULL AFTER user_id,
    ADD KEY project_id (project_id),
    ADD CONSTRAINT tasks_ibfk_3 FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE SET NULL;

-- ---- 3. les projets ----
INSERT INTO projects (id, name, description) VALUES
(1, 'Gestionnaire de tâches', 'Développement de cette application : tâches, commentaires, filtres, tri et pagination.'),
(2, 'Site vitrine de la médiathèque', 'Création du site internet de la médiathèque : présentation, horaires, agenda des animations.'),
(3, 'Application mobile de réservation', 'Application pour réserver une salle de réunion depuis son téléphone.');

-- toutes les tâches déjà présentes appartiennent au premier projet
UPDATE tasks SET project_id = 1;

-- ---- 4. jeu d'essai ----
-- les tâches commencées (statut autre que "new") ont une date de début, les "new" n'en ont pas

-- Projet 2 : site vitrine (10 tâches)
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Recueillir les besoins de la médiathèque', 'Réunion avec la directrice et liste des pages souhaitées', 'done', 3, '2026-11-16 09:00:00', '2026-11-20' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Réaliser la maquette de la page d''accueil', 'Maquette sur papier puis version numérique validée par le client', 'done', 2, '2026-11-23 10:00:00', '2026-11-30' FROM users WHERE username = 'malicia_user';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Choisir la charte graphique', 'Couleurs, police et logo de la médiathèque', 'done', 2, '2026-11-24 14:00:00', '2026-12-01' FROM users WHERE username = 'malicia_user';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Intégrer la page d''accueil en HTML/CSS', 'Page responsive : ordinateur, tablette et téléphone', 'doing', 3, '2026-12-02 09:30:00', '2026-12-12' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Créer la page des horaires', 'Tableau des horaires d''ouverture et des fermetures exceptionnelles', 'doing', 2, '2026-12-07 11:00:00', '2026-12-14' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Agenda des animations', 'Liste des animations du mois avec date, heure et public', 'waiting', 2, '2026-12-04 15:00:00', '2026-12-18' FROM users WHERE username = 'xavier_user';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Formulaire de contact', 'Envoi d''un message à la médiathèque avec vérification des champs', 'new', 2, NULL, '2026-12-19' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Rédiger les mentions légales', 'Mentions légales et politique de confidentialité (RGPD)', 'new', 1, NULL, '2027-01-08' FROM users WHERE username = 'xavier_user';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Tester le site sur plusieurs navigateurs', 'Chrome, Firefox, Edge et Safari sur téléphone', 'new', 2, NULL, '2027-01-12' FROM users WHERE username = 'malicia_user';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 2, 'Mettre le site en ligne', 'Achat du nom de domaine, hébergement et mise en production', 'new', 3, NULL, '2027-01-15' FROM users WHERE username = 'gestionProjet';

-- Projet 3 : application mobile (10 tâches)
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Lister les fonctionnalités de l''application', 'Réserver, annuler, voir ses réservations, recevoir un rappel', 'done', 3, '2026-11-25 09:00:00', '2026-11-28' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Dessiner les écrans', 'Accueil, liste des salles, réservation et profil', 'done', 2, '2026-11-30 10:00:00', '2026-12-05' FROM users WHERE username = 'malicia_user';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Concevoir la base de données', 'Tables salles, réservations et utilisateurs (MCD puis MLD)', 'doing', 3, '2026-12-03 14:00:00', '2026-12-11' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Créer l''API de réservation', 'Routes pour lister les salles et créer une réservation', 'doing', 3, '2026-12-08 09:00:00', '2026-12-20' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Écran de connexion', 'Connexion avec identifiant et mot de passe', 'waiting', 2, '2026-12-05 16:00:00', '2026-12-18' FROM users WHERE username = 'toto';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Empêcher les doubles réservations', 'Une salle ne peut pas être réservée deux fois sur le même créneau', 'new', 3, NULL, '2027-01-05' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Notifications de rappel', 'Rappel envoyé 15 minutes avant la réunion', 'new', 1, NULL, '2027-01-20' FROM users WHERE username = 'toto';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Historique des réservations', 'Liste des réservations passées et à venir de l''utilisateur', 'new', 2, NULL, '2027-01-22' FROM users WHERE username = 'malicia_user';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Tests sur Android et iPhone', 'Vérifier l''affichage et les réservations sur les deux systèmes', 'new', 2, NULL, '2027-02-01' FROM users WHERE username = 'xavier_user';
INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
SELECT id, 3, 'Publication sur les magasins d''applications', 'Préparer les captures d''écran et la description', 'abandoned', 1, '2026-12-01 10:00:00', NULL FROM users WHERE username = 'gestionProjet';
