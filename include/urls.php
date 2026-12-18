<?php
    // ===== Liens vers la liste des tâches (index.php) =====
    // UN SEUL endroit construit ces adresses : la liste (tri, pagination, filtres),
    // le tableau de bord (cartes cliquables) et les retours après une action.

    // paramètres que la liste comprend (tous les autres sont ignorés)
    const PARAMS_LISTE = ['projet', 'priority', 'status', 'user_id', 'date_from', 'date_to',
                          'echeance', 'commentaires', 'ouvertes', 'sort', 'order', 'limit', 'page'];

    /**
     * Adresse de la liste avec les paramètres donnés, ex : urlTaches(['status' => 'done'])
     * -> "./index.php?status=done". Les paramètres vides ou inconnus ne sont pas écrits.
     * Le résultat doit être passé dans htmlspecialchars() avant d'être mis dans un attribut href.
     */
    function urlTaches($params = []){
        $garde = [];
        foreach (PARAMS_LISTE as $nom) {
            if (isset($params[$nom]) && is_scalar($params[$nom]) && (string)$params[$nom] !== '') {
                $garde[$nom] = (string)$params[$nom];
            }
        }
        return './index.php'.(count($garde) > 0 ? '?'.http_build_query($garde) : '');
    }

    /**
     * Paramètres de la liste contenus dans une chaîne "a=1&b=2" (champ caché "retour" d'un formulaire),
     * pour revenir exactement sur la même liste après une action (suppression, membres...).
     */
    function paramsDepuisRetour($retour){
        $params = [];
        if (is_string($retour)) {
            parse_str($retour, $params);
        }
        return array_filter($params, 'is_string');     // un tableau dans l'URL est ignoré
    }
?>
