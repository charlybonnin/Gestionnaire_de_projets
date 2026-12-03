-- [E6] Ajout de la date de début d'une tâche.
-- Elle reste vide (NULL) tant que la tâche est "Nouveau",
-- et elle est remplie automatiquement quand la tâche passe "En cours" (voir updateTask() dans include/tasks.php).

ALTER TABLE tasks
    ADD COLUMN start_date DATETIME NULL DEFAULT NULL AFTER due_date;
