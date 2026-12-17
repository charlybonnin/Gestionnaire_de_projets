<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    $commentaire = Commentaire::trouver($_POST['id'] ?? '');

    // seulement l'auteur peut modifier son commentaire
    if ($commentaire && $commentaire->peutModifier($utilisateur)) {
        $commentaire->setContent($_POST['content'] ?? '');
        if (count($commentaire->valider()) == 0) {          // contenu obligatoire
            $commentaire->modifier($utilisateur);
        }
        header("Location: ./task.php?id=".$commentaire->getTaskId()."#comment-".$commentaire->getId()); exit();
    }
    header("Location: ./index.php"); exit();
?>
