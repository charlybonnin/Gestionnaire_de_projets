<?php
    require_once(__DIR__."/bdd.php");
    require_once(__DIR__."/urls.php");

    // Fonctions communes aux scripts sendMember.php, updateMember.php et deleteMember.php
    // (les règles et les requêtes sont dans l'objet Membre : classes/Membre.php)

    /**
     * Adresse de retour vers la liste des tâches du projet, en gardant les filtres, le tri et la page.
     * $retour = la partie "?..." de l'adresse de la liste, envoyée par un champ caché du formulaire.
     * On ne garde que les paramètres connus de la liste : l'adresse ne peut pas mener ailleurs.
     */
    function urlRetourListe($projectId, $retour){
        // urlTaches() (include/urls.php) ne garde que les paramètres connus de la liste
        $params = paramsDepuisRetour($retour);
        $params['projet'] = $projectId;
        return urlTaches($params).'#membres';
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
