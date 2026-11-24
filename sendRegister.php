<?php
    session_start();
    include("./include/bdd.php");

    // le formulaire doit contenir le bon jeton (protection CSRF)
    checkCsrf();

    // on vérifie que le formulaire a bien été envoyé
    if (isset($_POST['login']) && isset($_POST['email']) && isset($_POST['password'])) {
        $login = trim($_POST['login']);
        $email = trim($_POST['email']);

        // vérifications côté serveur (le HTML peut être contourné, donc on revérifie ici)
        // login : 3 à 50 caractères, lettres / chiffres / . _ - seulement
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $login)) {
            header("Location: ./register.php?erreur=login"); exit();
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            header("Location: ./register.php?erreur=email"); exit();
        }
        if (strlen($_POST['password']) < 8) {
            header("Location: ./register.php?erreur=password"); exit();
        }

        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);    // on hash le mot de passe avant de l'enregistrer

        try {
            $pdo = new PDO($dsn, $user, $pass, $options);

            // on regarde si le login ou l'email existe déjà
            $sql = "SELECT id FROM users WHERE username = :login OR email = :email";
            $req = $pdo->prepare($sql);
            $req->execute(['login' => $login, 'email' => $email]);

            if ($req->fetch()) {
                header("Location: ./register.php?erreur=existe"); exit();
            }

            // role_id 2 = Utilisateur
            $sql = "INSERT INTO users (username, email, password, role_id) VALUES (:login, :email, :password, 2)";
            $req = $pdo->prepare($sql);
            $req->execute(['login' => $login, 'email' => $email, 'password' => $password]);

            header("Location: ./login.php?inscrit=1"); exit();
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            die("Erreur de connexion à la base de données.");
        }
    } else {
        header("Location: ./register.php"); exit();
    }
?>
