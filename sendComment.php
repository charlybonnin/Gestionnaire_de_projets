<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // on vérifie que l'utilisateur a le droit de voir la tache (la sienne, ou admin)
    $tache = isset($_POST['task_id']) ? Tache::trouver($_POST['task_id'], $utilisateur) : null;
    if (!$tache) {
        header("Location: ./index.php"); exit();
    }

    // l'objet Commentaire nettoie le contenu lui-même (espaces retirés)
    $commentaire = new Commentaire($tache->getId(), $utilisateur->getId(), $_POST['content'] ?? '');

    // si c'est une réponse : le commentaire parent doit exister et être sur la même tache
    // (une réponse à une réponse est rattachée au commentaire principal : un seul niveau)
    if (!empty($_POST['parent_id']) && !$commentaire->repondreA(Commentaire::trouver($_POST['parent_id']))) {
        header("Location: ./task.php?id=".$tache->getId()); exit();
    }

    // contenu obligatoire
    if (count($commentaire->valider()) == 0) {
        $commentaire->ajouter();
    }

    // pour une réponse on revient directement sur la discussion
    $ancre = $commentaire->estReponse() ? '#comment-'.$commentaire->getParentId() : '';
    header("Location: ./task.php?id=".$tache->getId().$ancre); exit();
?>
