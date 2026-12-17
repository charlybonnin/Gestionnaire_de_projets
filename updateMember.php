<?php
    session_start();
    include("./include/membres.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // le membre doit exister ; on se sert de SON projet (pas d'un projet envoyé par le formulaire)
    $membre = Membre::trouver($_POST['id'] ?? '');
    if (!$membre) {
        header("Location: ./index.php"); exit();
    }
    $retour = urlRetourListe($membre->getProjectId(), $_POST['retour'] ?? '');

    // seuls l'admin et les chefs de ce projet peuvent changer un rôle
    if (!Membre::peutGerer($utilisateur, $membre->getProjectId())) {
        retourMembres($retour, 'erreur', "Vous n'avez pas le droit de gérer les membres de ce projet.");
    }

    $etaitChef = $membre->estChef();
    $membre->setRole($_POST['role'] ?? '');
    $erreurs = $membre->valider();
    if (count($erreurs) > 0) {
        retourMembres($retour, 'erreur', $erreurs[0]);
    }

    // un chef de projet (non admin) ne peut pas enlever le rôle du dernier chef :
    // sinon plus personne ne pourrait gérer les membres de ce projet
    if ($etaitChef && !$membre->estChef() && !$utilisateur->estAdmin() && Membre::nbChefs($membre->getProjectId()) <= 1) {
        retourMembres($retour, 'erreur', 'Le projet doit garder au moins un chef de projet.');
    }

    $membre->modifierRole();
    retourMembres($retour, 'ok', 'Rôle de '.$membre->getUsername().' modifié.');
?>
