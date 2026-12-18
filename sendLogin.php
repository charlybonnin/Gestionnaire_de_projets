<?php
    session_start();
    include("./include/bdd.php");

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // on vérifie que le formulaire a bien été envoyé
    if (isset($_POST['login']) && isset($_POST['password']) && is_string($_POST['login']) && is_string($_POST['password'])) {
        // on cherche l'utilisateur par son login (objet User, ou null s'il n'existe pas)
        $utilisateur = User::trouverParLogin($_POST['login']);

        // le mot de passe est hashé dans la base : l'objet le vérifie avec password_verify
        if ($utilisateur && $utilisateur->verifierMotDePasse($_POST['password'])) {
            $utilisateur->connecter();      // nouvel id de session + id, login et rôle dans $_SESSION
            header("Location: ./dashboard.php"); exit();   // tableau de bord juste après la connexion
        }
        header("Location: ./login.php?erreur=1"); exit();
    }
    header("Location: ./login.php"); exit();
?>
