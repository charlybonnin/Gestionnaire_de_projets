-- [E6] Remplit la date de début des tâches qui existaient AVANT l'ajout de la colonne start_date.
-- Ces tâches ont déjà commencé (statut autre que "new") mais n'ont pas de date de début.
-- On ne connaît pas la vraie date : on met une valeur approchée,
-- quelques jours après leur création (1 à 7 jours selon l'id), pour que le tri par date de début ait du sens.
-- Les tâches "new" ne sont pas touchées : elles n'ont pas commencé, donc pas de date de début.
-- À exécuter une seule fois, après 01_ajout_start_date.sql (sans effet si les dates sont déjà remplies).

UPDATE tasks
SET start_date = DATE_ADD(created_at, INTERVAL (id MOD 7) + 1 DAY)
WHERE status <> 'new'
  AND start_date IS NULL;
