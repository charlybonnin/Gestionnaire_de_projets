<?php
    session_start();
    include("./include/tasks.php");

    // si l'utilisateur est pas connecté on le renvoie sur le login
    if (!isset($_SESSION['id'])) {
        header("Location: ./login.php"); exit();
    }

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // on vérifie que le formulaire a bien été envoyé
    // titre obligatoire et 150 caractères max (taille de la colonne en base)
    $title = trim($_POST['title'] ?? '');
    if ($title != '' && mb_strlen($title) <= 150) {
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
            addTask($pdo, $_SESSION['id'], $title, $_POST['description'] ?? '');
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            die("Erreur de connexion à la base de données.");
        }
    }
    header("Location: ./index.php"); exit();
?>
