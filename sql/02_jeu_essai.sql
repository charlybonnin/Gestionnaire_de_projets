-- [E6] Jeu d'essai pour tester la pagination et le tri.
-- Ajoute 14 tâches : avec les 11 déjà présentes, on arrive à 25 tâches au total,
-- dont 11 pour l'utilisateur "gestionProjet" (il en avait déjà 1, on en ajoute 10).
-- Les tâches qui ont commencé (statut autre que "new") ont une date de début (start_date),
-- les tâches "new" n'en ont pas (NULL), comme le fait l'application.
-- À exécuter UNE seule fois, après 01_ajout_start_date.sql.

SET NAMES utf8mb4;

-- ---- 10 tâches pour gestionProjet ----
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Rédiger le cahier des charges', 'Recueillir les besoins et les valider avec le client', 'done', 3, '2026-11-02 09:00:00', '2026-11-10' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Planifier les sprints', 'Découper le projet en sprints de deux semaines', 'done', 2, '2026-11-04 10:30:00', '2026-11-12' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Maquetter les écrans', 'Liste des tâches, détail, formulaires', 'doing', 2, '2026-11-10 14:00:00', '2026-11-28' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Créer la base de données', 'Tables users, tasks, comments et clés étrangères', 'doing', 3, '2026-11-12 09:15:00', '2026-11-26' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Développer la pagination', '10, 20 ou 30 tâches par page', 'doing', 3, '2026-11-20 08:45:00', '2026-11-30' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Ajouter le tri des tâches', 'Tri par numéro, date de début et statut', 'waiting', 2, '2026-11-18 11:00:00', '2026-12-02' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Écrire les tests', 'Cas normaux et valeurs interdites dans l''URL', 'new', 2, NULL, '2026-12-05' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Préparer la recette', 'Scénarios de validation avec le client', 'new', 1, NULL, '2026-12-10' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Rédiger la documentation', 'Guide utilisateur et documentation technique', 'new', 1, NULL, '2026-12-15' FROM users WHERE username = 'gestionProjet';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Former les utilisateurs', 'Session de formation annulée par le client', 'abandoned', 1, '2026-11-15 16:00:00', '2026-12-20' FROM users WHERE username = 'gestionProjet';

-- ---- 4 tâches pour les autres utilisateurs ----
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Valider le budget 2027', 'En attente du retour de la direction', 'waiting', 3, '2026-11-16 09:00:00', '2026-12-01' FROM users WHERE username = 'logan_admin';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Réserver la salle de réunion', 'Salle B, jeudi matin', 'done', 1, '2026-11-05 13:30:00', '2026-11-08' FROM users WHERE username = 'malicia_user';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Mettre à jour le règlement du forum', 'Ajouter les règles sur les signalements', 'doing', 2, '2026-11-19 10:00:00', '2026-12-03' FROM users WHERE username = 'xavier_user';
INSERT INTO tasks (user_id, title, description, status, priority, start_date, due_date)
SELECT id, 'Organiser le pot de fin d''année', 'Choisir la date et le traiteur', 'new', 1, NULL, '2026-12-18' FROM users WHERE username = 'toto';
