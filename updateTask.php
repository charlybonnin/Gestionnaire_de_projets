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
    if (isset($_POST['id']) && $title != '' && mb_strlen($title) <= 150) {
        // on accepte que les valeurs prévues dans la base
        $status = array_key_exists($_POST['status'] ?? '', getStatuts()) ? $_POST['status'] : 'new';
        $priority = in_array($_POST['priority'] ?? '', ['1', '2', '3']) ? $_POST['priority'] : 2;

        // date vide = pas d'échéance ; sinon elle doit être une vraie date au format AAAA-MM-JJ
        $due_date = null;
        if (!empty($_POST['due_date'])) {
            $date = DateTime::createFromFormat('Y-m-d', $_POST['due_date']);
            if ($date && $date->format('Y-m-d') === $_POST['due_date']) {
                $due_date = $_POST['due_date'];
            }
        }

        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
            updateTask($pdo, $_POST['id'], $_SESSION['id'], $title, $_POST['description'] ?? '', $status, $priority, $due_date);
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            die("Erreur de connexion à la base de données.");
        }
        header("Location: ./task.php?id=".(int)$_POST['id']."&modifie=1"); exit();
    }
    header("Location: ./index.php"); exit();
?>
