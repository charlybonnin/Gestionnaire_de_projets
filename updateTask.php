<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    if (isset($_POST['id'])) {
        // on charge la tâche : seulement si c'est la sienne (false = pas de passe-droit admin pour modifier)
        $tache = Tache::trouver($_POST['id'], $utilisateur, false);

        if ($tache) {
            // l'objet nettoie les valeurs lui-même :
            // statut / priorité inconnus -> valeur par défaut, date invalide -> pas d'échéance
            $tache->setProjet(Projet::trouver($_POST['project_id'] ?? ''));   // [Projet] projet inexistant -> aucun
            $tache->setTitle($_POST['title'] ?? '');
            $tache->setDescription($_POST['description'] ?? '');
            $tache->changerStatut($_POST['status'] ?? '');      // met aussi à jour la date de début
            $tache->setPriority($_POST['priority'] ?? 2);
            $tache->setDueDate($_POST['due_date'] ?? '');

            // titre obligatoire et 150 caractères max
            if (count($tache->valider()) == 0) {
                $tache->modifier($utilisateur);
                header("Location: ./task.php?id=".$tache->getId()."&modifie=1"); exit();
            }
        }
    }
    header("Location: ./index.php"); exit();
?>
