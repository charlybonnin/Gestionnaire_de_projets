<?php
    session_start();
    include("./include/membres.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // suppression seulement en POST avec le bon jeton (protection CSRF)
    checkCsrf();

    // le membre doit exister ; on se sert de SON projet (pas d'un projet envoyé par le formulaire)
    $membre = Membre::trouver($_POST['id'] ?? '');
    if (!$membre) {
        header("Location: ./index.php"); exit();
    }
    $retour = urlRetourListe($membre->getProjectId(), $_POST['retour'] ?? '');

    // seuls l'admin et les chefs de ce projet peuvent retirer un membre
    if (!Membre::peutGerer($utilisateur, $membre->getProjectId())) {
        retourMembres($retour, 'erreur', "Vous n'avez pas le droit de gérer les membres de ce projet.");
    }

    // un chef de projet (non admin) ne peut pas retirer le dernier chef du projet
    if ($membre->estChef() && !$utilisateur->estAdmin() && Membre::nbChefs($membre->getProjectId()) <= 1) {
        retourMembres($retour, 'erreur', 'Le projet doit garder au moins un chef de projet.');
    }

    // le membre quitte le projet ; ses tâches ne sont pas touchées
    $membre->retirer();
    retourMembres($retour, 'ok', $membre->getUsername().' a été retiré du projet.');
?>
