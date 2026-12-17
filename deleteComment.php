<?php
    session_start();
    include("./include/tasks.php");
    include("./include/comments.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // suppression seulement en POST avec le bon jeton (protection CSRF)
    checkCsrf();

    if (isset($_POST['id'])) {
        $comment = selectCommentById($_POST['id']);

        // l'auteur ou un admin peut supprimer le commentaire
        if ($comment && canDeleteComment($comment, $utilisateur)) {
            deleteComment($comment['id']);
            header("Location: ./task.php?id=".$comment['task_id']); exit();
        }
    }
    header("Location: ./index.php"); exit();
?>
