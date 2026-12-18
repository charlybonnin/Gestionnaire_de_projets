<?php
    session_start();
    include("./include/bdd.php");

    // on garde le login tapé (dans la session, pas dans l'URL) pour le réafficher en cas d'erreur
    $login = isset($_POST['login']) && is_string($_POST['login']) ? trim($_POST['login']) : '';
    $_SESSION['login_saisi'] = mb_substr($login, 0, 50);

    // le formulaire doit contenir le bon jeton (protection CSRF)
    // jeton absent ou périmé (session expirée, page restée ouverte longtemps) : on renvoie vers le formulaire
    if (!csrfValide()) {
        header("Location: ./login.php?erreur=jeton"); exit();
    }

    // on vérifie que le formulaire a bien été envoyé
    if ($login !== '' && isset($_POST['password']) && is_string($_POST['password'])) {
        // on cherche l'utilisateur par son login (objet User, ou null s'il n'existe pas)
        $utilisateur = User::trouverParLogin($login);

        // le mot de passe est hashé dans la base : l'objet le vérifie avec password_verify
        if ($utilisateur && $utilisateur->verifierMotDePasse($_POST['password'])) {
            unset($_SESSION['login_saisi']);
            $utilisateur->connecter();      // session_regenerate_id(true) + id, login et rôle dans $_SESSION
            header("Location: ./dashboard.php"); exit();
        }
    }
    // même message que le login ou le mot de passe soit faux : on ne dit pas lequel (un pirate ne saura pas si le compte existe)
    header("Location: ./login.php?erreur=identifiants"); exit();
?>
