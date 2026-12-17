<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    $utilisateur = User::exigerConnexion();

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // on crée l'objet Tache à partir du formulaire, puis il vérifie lui-même ses données
    // (titre obligatoire et 150 caractères max)
    $tache = new Tache($utilisateur->getId(), $_POST['title'] ?? '', $_POST['description'] ?? '');
    if (count($tache->valider()) == 0) {
        // [Projet] on vérifie que le projet choisi existe (sinon : pas de projet)
        $tache->setProjet(Projet::trouver($_POST['project_id'] ?? ''));
        $tache->ajouter();
    }
    // [Projet] retour sur la liste du projet de la tâche
    header("Location: ./index.php".($tache->getProjectId() ? '?projet='.$tache->getProjectId() : '')); exit();
?>
