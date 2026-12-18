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

    // le formulaire a-t-il été envoyé en POST avec le bon jeton ? (true / false, sans rien arrêter)
    // utilisé seul par sendLogin.php, pour renvoyer vers le formulaire avec un message clair
    function csrfValide(){
        $jeton = $_POST['csrf_token'] ?? '';
        return $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['csrf_token'])
            && is_string($jeton) && hash_equals($_SESSION['csrf_token'], $jeton);
    }

    // à appeler au début de chaque script de traitement : si le jeton est absent ou faux, on arrête tout
    function checkCsrf(){
        if (!csrfValide()) {
            http_response_code(403);
            die("Requête refusée (jeton de sécurité invalide). Retournez sur la page et réessayez.");
        }
    }
?>
