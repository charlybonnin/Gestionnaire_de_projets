<?php
    require_once(__DIR__."/bdd.php");

    // Fonctions communes aux scripts sendMember.php, updateMember.php et deleteMember.php
    // (les règles et les requêtes sont dans l'objet Membre : classes/Membre.php)

    /**
     * Adresse de retour vers la liste des tâches du projet, en gardant les filtres, le tri et la page.
     * $retour = la partie "?..." de l'adresse de la liste, envoyée par un champ caché du formulaire.
     * On ne garde que les paramètres connus de la liste : l'adresse ne peut pas mener ailleurs.
     */
    function urlRetourListe($projectId, $retour){
        $params = [];
        if (is_string($retour)) {
            parse_str($retour, $params);
        }
        $autorises = ['priority', 'status', 'user_id', 'date_from', 'date_to', 'sort', 'order', 'limit', 'page'];
        $garde = [];
        foreach ($autorises as $nom) {
            if (isset($params[$nom]) && is_string($params[$nom]) && $params[$nom] !== '') {
                $garde[$nom] = $params[$nom];
            }
        }
        $garde['projet'] = $projectId;
        return './index.php?'.http_build_query($garde).'#membres';
    }

    // message affiché une seule fois en haut du panneau des membres (rangé dans la session)
    function messageMembres($type, $texte){
        $_SESSION['membres_message'] = ['type' => $type, 'texte' => $texte];
    }

    // enregistre le message puis renvoie vers la liste
    function retourMembres($url, $type, $texte){
        messageMembres($type, $texte);
        header("Location: ".$url); exit();
    }
?>
