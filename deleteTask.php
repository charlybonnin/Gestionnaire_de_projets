<?php
    session_start();
    include("./include/tasks.php");
    require_once("./include/urls.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // suppression seulement en POST avec le bon jeton (protection CSRF)
    checkCsrf();

    if (isset($_POST['id'])){
        Tache::supprimer($_POST['id'], $utilisateur);   // seulement si c'est sa tâche
    }
    // retour sur la même liste (filtres, tri, page) ; urlTaches() ne garde que les paramètres connus
    header("Location: ".urlTaches(paramsDepuisRetour($_POST['retour'] ?? ''))); exit();
?>
