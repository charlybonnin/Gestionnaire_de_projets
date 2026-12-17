<?php
    session_start();
    include("./include/membres.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // le projet doit exister
    $projet = Projet::trouver($_POST['project_id'] ?? '');
    if (!$projet) {
        header("Location: ./index.php"); exit();
    }
    $retour = urlRetourListe($projet->getId(), $_POST['retour'] ?? '');

    // seuls l'admin et les chefs de ce projet peuvent ajouter un membre
    if (!Membre::peutGerer($utilisateur, $projet->getId())) {
        retourMembres($retour, 'erreur', "Vous n'avez pas le droit de gérer les membres de ce projet.");
    }

    // l'utilisateur choisi doit exister
    $idChoisi = $_POST['user_id'] ?? '';
    $nouveau = is_string($idChoisi) && ctype_digit($idChoisi) ? User::trouver((int)$idChoisi) : null;
    if (!$nouveau) {
        retourMembres($retour, 'erreur', 'Choisissez un utilisateur.');
    }

    // pas de doublon : un utilisateur n'est membre qu'une fois par projet
    if (Membre::trouverDansProjet($projet->getId(), $nouveau->getId())) {
        retourMembres($retour, 'erreur', $nouveau->getUsername().' est déjà membre de ce projet.');
    }

    $membre = new Membre($projet->getId(), $nouveau->getId(), $_POST['role'] ?? '');
    $erreurs = $membre->valider();
    if (count($erreurs) > 0) {
        retourMembres($retour, 'erreur', $erreurs[0]);
    }

    $membre->ajouter();
    retourMembres($retour, 'ok', $nouveau->getUsername().' a été ajouté au projet.');
?>
