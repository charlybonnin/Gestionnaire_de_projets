<?php
    session_start();
    include("./include/bdd.php");

    User::deconnecter();      // vide et supprime la session donc l'utilisateur est déconnecté
    header("Location: ./login.php"); exit();
?>
