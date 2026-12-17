<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // suppression seulement en POST avec le bon jeton (protection CSRF)
    checkCsrf();

    if (isset($_POST['id'])){
        Tache::supprimer($_POST['id'], $utilisateur);   // seulement si c'est sa tâche
    }
    header("Location: ./index.php"); exit(); //redirige vers index pour mettre à jour direct la page
?>
