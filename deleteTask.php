<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    if (!isset($_SESSION['id'])) {
        header("Location: ./login.php"); exit();
    }

    // suppression seulement en POST avec le bon jeton (protection CSRF)
    checkCsrf();

    if (isset($_POST['id'])){
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
            Tache::supprimer($pdo, $_POST['id'], $_SESSION['id']);   // seulement si c'est sa tâche
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            die("Erreur de connexion à la base de données.");
        }
    }
    header("Location: ./index.php"); exit(); //redirige vers index pour mettre à jour direct la page
?>
