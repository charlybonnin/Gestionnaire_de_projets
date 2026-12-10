<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    if (!isset($_SESSION['id'])) {
        header("Location: ./login.php"); exit();
    }

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // on crée l'objet Tache à partir du formulaire, puis il vérifie lui-même ses données
    // (titre obligatoire et 150 caractères max)
    $tache = new Tache($_SESSION['id'], $_POST['title'] ?? '', $_POST['description'] ?? '');
    if (count($tache->valider()) == 0) {
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
            // [Projet] on vérifie que le projet choisi existe (sinon : pas de projet)
            $tache->setProjet(Projet::trouver($pdo, $_POST['project_id'] ?? ''));
            $tache->ajouter($pdo);
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            die("Erreur de connexion à la base de données.");
        }
    }
    // [Projet] retour sur la liste du projet de la tâche
    header("Location: ./index.php".($tache->getProjectId() ? '?projet='.$tache->getProjectId() : '')); exit();
?>
