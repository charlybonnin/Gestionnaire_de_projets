<?php
    // protection CSRF : chaque formulaire envoie un jeton secret stocké dans la session.
    // un site pirate ne connait pas ce jeton, donc il ne peut pas faire agir l'utilisateur à sa place.
    // (la session doit être démarrée avant d'appeler ces fonctions)

    // renvoie le jeton de la session (on le crée la première fois)
    function csrfToken(){
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));   // 64 caractères aléatoires
        }
        return $_SESSION['csrf_token'];
    }

    // champ caché à mettre dans chaque formulaire POST
    function csrfField(){
        return '<input type="hidden" name="csrf_token" value="'.csrfToken().'" />';
    }

    // à appeler au début de chaque script de traitement : si le jeton est absent ou faux, on arrête tout
    function checkCsrf(){
        $jeton = $_POST['csrf_token'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $jeton)) {
            http_response_code(403);
            die("Requête refusée (jeton de sécurité invalide). Retournez sur la page et réessayez.");
        }
    }
?>
