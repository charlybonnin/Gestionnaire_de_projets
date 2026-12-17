<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // suppression seulement en POST avec le bon jeton (protection CSRF)
    checkCsrf();

    $commentaire = Commentaire::trouver($_POST['id'] ?? '');

    // l'auteur ou un admin peut supprimer le commentaire (ses réponses partent avec lui)
    if ($commentaire && $commentaire->peutSupprimer($utilisateur)) {
        $commentaire->supprimer();
        header("Location: ./task.php?id=".$commentaire->getTaskId()); exit();
    }
    header("Location: ./index.php"); exit();
?>
