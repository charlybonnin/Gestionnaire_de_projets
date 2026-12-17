<?php
    session_start();
    include("./include/bdd.php");

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // on vérifie que le formulaire a bien été envoyé
    if (isset($_POST['login']) && isset($_POST['email']) && isset($_POST['password'])
        && is_string($_POST['login']) && is_string($_POST['email']) && is_string($_POST['password'])) {

        $nouveau = new User($_POST['login'], $_POST['email']);

        // vérifications côté serveur (le HTML peut être contourné) : login, email, mot de passe
        $erreurs = $nouveau->valider($_POST['password']);
        if (count($erreurs) > 0) {
            header("Location: ./register.php?erreur=".$erreurs[0]); exit();
        }

        // le login ou l'email est déjà pris
        if (User::existe($nouveau->getUsername(), $nouveau->getEmail())) {
            header("Location: ./register.php?erreur=existe"); exit();
        }

        $nouveau->setMotDePasse($_POST['password']);   // on garde seulement le hash
        $nouveau->ajouter();                           // rôle "Utilisateur" par défaut

        header("Location: ./login.php?inscrit=1"); exit();
    }
    header("Location: ./register.php"); exit();
?>
