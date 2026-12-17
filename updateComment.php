<?php
    session_start();
    include("./include/tasks.php");
    include("./include/comments.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    if (isset($_POST['id']) && isset($_POST['content']) && is_string($_POST['content']) && trim($_POST['content']) != '') {
        $comment = selectCommentById($_POST['id']);

        // seulement l'auteur peut modifier son commentaire
        if ($comment && canEditComment($comment, $utilisateur)) {
            updateComment($comment['id'], $utilisateur->getId(), trim($_POST['content']));
            header("Location: ./task.php?id=".$comment['task_id']); exit();
        }
    }
    header("Location: ./index.php"); exit();
?>
