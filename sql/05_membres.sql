-- Objet Membre : les membres d'un projet et leur rôle dans ce projet.
--   1. table project_members (lien utilisateur <-> projet + rôle)
--   2. jeu d'essai : des membres pour les 3 projets
-- À exécuter UNE seule fois, après 04_projets.sql.
--
-- Le rôle est un texte libre (50 caractères max) : chaque projet peut avoir ses propres rôles,
-- et un même utilisateur peut avoir un rôle différent dans chaque projet.
-- Les membres sont indépendants des tâches : ajouter ou retirer un membre ne touche à aucune tâche.

SET NAMES utf8mb4;

-- ---- 1. table des membres ----
-- UNIQUE (project_id, user_id) : un utilisateur ne peut pas être 2 fois membre du même projet
-- ON DELETE CASCADE : si on supprime le projet ou l'utilisateur, ses lignes de membre partent avec
CREATE TABLE project_members (
    id INT(11) NOT NULL AUTO_INCREMENT,
    project_id INT(11) NOT NULL,
    user_id INT(11) NOT NULL,
    role VARCHAR(50) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY project_user (project_id, user_id),
    KEY user_id (user_id),
    CONSTRAINT project_members_ibfk_1 FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE CASCADE,
    CONSTRAINT project_members_ibfk_2 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ---- 2. jeu d'essai ----
-- users : 2 = malicia_user, 3 = xavier_user, 10 = gestionProjet, 11 = toto
-- gestionProjet est chef de projet des 3 projets (il peut donc gérer leurs membres)
INSERT INTO project_members (project_id, user_id, role) VALUES
-- Projet 1 : Gestionnaire de tâches
(1, 10, 'Chef de projet'),
(1, 2,  'Développeuse'),
(1, 3,  'Testeur'),
(1, 11, 'Collaborateur'),
-- Projet 2 : Site vitrine de la médiathèque
(2, 10, 'Chef de projet'),
(2, 2,  'Designer'),
(2, 3,  'Développeur'),
(2, 11, 'Responsable communication'),
-- Projet 3 : Application mobile de réservation
(3, 10, 'Chef de projet'),
(3, 2,  'Développeuse'),
(3, 3,  'Testeur'),
(3, 11, 'Développeur');
