<?php
    // ===== Calculs du tableau de bord (dashboard.php) =====
    // Toutes les requêtes sont PRÉPARÉES (objet BDD) et AGRÉGÉES (COUNT / SUM / GROUP BY) :
    // c'est MySQL qui compte, on ne charge pas toutes les tâches en PHP.
    // Mêmes droits que la liste : l'admin compte toutes les tâches, un utilisateur seulement les siennes.
    require_once(__DIR__.'/bdd.php');

    // condition "tâches visibles" commune à toutes les requêtes : [morceau de WHERE, paramètres]
    function statsVisibles($utilisateur){
        if ($utilisateur->estAdmin()) {
            return ['1 = 1', []];
        }
        return ['tasks.user_id = :me', ['me' => $utilisateur->getId()]];
    }

    // pourcentage arrondi (0 si le total est nul : pas de division par zéro)
    function pourcentage($nombre, $total){
        return $total > 0 ? (int)round($nombre * 100 / $total) : 0;
    }

    /**
     * 1. Chiffres des cartes de synthèse.
     * "En retard" et "sous 7 jours" ne comptent que les tâches encore ouvertes (ni done ni abandoned),
     * exactement comme le filtre ?echeance= de la liste : le chiffre de la carte = le nombre de lignes affichées.
     */
    function statsSynthese($utilisateur){
        [$vis, $params] = statsVisibles($utilisateur);
        $params['aujourdhui']  = date('Y-m-d');
        $params['aujourdhui2'] = date('Y-m-d');                  // un paramètre ne peut servir qu'une fois
        $params['aujourdhui3'] = date('Y-m-d');
        $params['dans7jours']  = date('Y-m-d', strtotime('+7 days'));

        $ligne = BDD::ligne("SELECT COUNT(*) AS taches,
                    SUM(status NOT IN ('done', 'abandoned')) AS ouvertes,
                    SUM(status = 'new')   AS nouvelles,
                    SUM(status = 'new' AND due_date < :aujourdhui3) AS nouvelles_retard,
                    SUM(status = 'done')  AS terminees,
                    SUM(status = 'doing') AS en_cours,
                    SUM(status NOT IN ('done', 'abandoned') AND due_date < :aujourdhui) AS en_retard,
                    SUM(status NOT IN ('done', 'abandoned') AND due_date BETWEEN :aujourdhui2 AND :dans7jours) AS semaine
                FROM tasks WHERE $vis", $params);

        [$vis, $params] = statsVisibles($utilisateur);
        $commentaires = BDD::valeur("SELECT COUNT(*) FROM comments JOIN tasks ON tasks.id = comments.task_id WHERE $vis", $params);

        // les projets sont communs à tout le monde (comme la liste déroulante)
        $projets = BDD::valeur("SELECT COUNT(*) FROM projects");

        // SUM() renvoie NULL quand il n'y a aucune ligne -> (int) donne 0
        return [
            'projets'      => (int)$projets,
            'taches'       => (int)$ligne['taches'],
            'ouvertes'     => (int)$ligne['ouvertes'],           // ni terminées ni abandonnées
            'nouvelles'    => (int)$ligne['nouvelles'],          // statut « Nouveau » (pas encore commencées)
            'nouvelles_retard' => (int)$ligne['nouvelles_retard'],
            'commentaires' => (int)$commentaires,
            'terminees'    => (int)$ligne['terminees'],
            'en_cours'     => (int)$ligne['en_cours'],
            'en_retard'    => (int)$ligne['en_retard'],
            'semaine'      => (int)$ligne['semaine'],
        ];
    }

    // 2a. nombre de tâches par statut : ['new' => 4, 'doing' => 2, ...] (les 5 statuts, même à 0)
    function statsParStatut($utilisateur){
        [$vis, $params] = statsVisibles($utilisateur);
        $resultat = array_fill_keys(array_keys(Tache::STATUTS), 0);
        foreach (BDD::lignes("SELECT status, COUNT(*) AS nb FROM tasks WHERE $vis GROUP BY status", $params) as $ligne) {
            if (isset($resultat[$ligne['status']])) {
                $resultat[$ligne['status']] = (int)$ligne['nb'];
            }
        }
        return $resultat;
    }

    // 2b. nombre de tâches par priorité : [1 => 3, 2 => 10, 3 => 5] (les 3 priorités, même à 0)
    function statsParPriorite($utilisateur){
        [$vis, $params] = statsVisibles($utilisateur);
        $resultat = array_fill_keys(array_keys(Tache::PRIORITES), 0);
        foreach (BDD::lignes("SELECT priority, COUNT(*) AS nb FROM tasks WHERE $vis GROUP BY priority", $params) as $ligne) {
            if (isset($resultat[(int)$ligne['priority']])) {
                $resultat[(int)$ligne['priority']] = (int)$ligne['nb'];
            }
        }
        return $resultat;
    }

    /**
     * 3. Avancement par projet : une ligne par projet (même sans tâche) + une ligne "Sans projet"
     * si des tâches n'ont pas de projet. La somme des lignes = nombre total de tâches.
     * Chaque ligne : ['id' => 3 ou 'aucun', 'nom' => ..., 'total' => 12, 'statuts' => ['new' => 2, ...], 'pourcent' => 40]
     */
    function statsParProjet($utilisateur){
        [$vis, $params] = statsVisibles($utilisateur);
        $vide = array_fill_keys(array_keys(Tache::STATUTS), 0);

        $lignes = [];
        foreach (Projet::tous() as $projet) {
            $lignes[$projet->getId()] = ['id' => $projet->getId(), 'nom' => $projet->getName(), 'total' => 0, 'statuts' => $vide];
        }
        $sansProjet = ['id' => 'aucun', 'nom' => 'Sans projet', 'total' => 0, 'statuts' => $vide];

        // une seule requête : nombre de tâches par (projet, statut) ; project_id NULL = sans projet
        $sql = "SELECT project_id, status, COUNT(*) AS nb FROM tasks WHERE $vis GROUP BY project_id, status";
        foreach (BDD::lignes($sql, $params) as $ligne) {
            $nb = (int)$ligne['nb'];
            if ($ligne['project_id'] === null || !isset($lignes[(int)$ligne['project_id']])) {
                $cible = &$sansProjet;
            } else {
                $cible = &$lignes[(int)$ligne['project_id']];
            }
            $cible['statuts'][$ligne['status']] = ($cible['statuts'][$ligne['status']] ?? 0) + $nb;
            $cible['total'] += $nb;
            unset($cible);                              // on casse la référence avant le tour suivant
        }

        if ($sansProjet['total'] > 0) {
            $lignes['aucun'] = $sansProjet;
        }
        foreach ($lignes as &$l) {
            $l['pourcent'] = pourcentage($l['statuts']['done'], $l['total']);
            $l['ouvertes'] = $l['total'] - $l['statuts']['done'] - $l['statuts']['abandoned'];
        }
        unset($l);
        return array_values($lignes);
    }

    // 4a. les 5 prochaines échéances (tâches encore ouvertes, échéance aujourd'hui ou plus tard)
    function statsProchainesEcheances($utilisateur, $nombre = 5){
        [$vis, $params] = statsVisibles($utilisateur);
        $params['aujourdhui'] = date('Y-m-d');
        $params['nombre'] = (int)$nombre;
        $sql = "SELECT tasks.*, users.username, projects.name AS project_name
                FROM tasks
                JOIN users ON users.id = tasks.user_id
                LEFT JOIN projects ON projects.id = tasks.project_id
                WHERE $vis AND tasks.status NOT IN ('done', 'abandoned') AND tasks.due_date >= :aujourdhui
                ORDER BY tasks.due_date, tasks.priority DESC, tasks.id
                LIMIT :nombre";
        return array_map([Tache::class, 'depuisLigne'], BDD::lignes($sql, $params));
    }

    // 4b. les 5 dernières tâches modifiées
    function statsDernieresModifiees($utilisateur, $nombre = 5){
        [$vis, $params] = statsVisibles($utilisateur);
        $params['nombre'] = (int)$nombre;
        $sql = "SELECT tasks.*, users.username, projects.name AS project_name
                FROM tasks
                JOIN users ON users.id = tasks.user_id
                LEFT JOIN projects ON projects.id = tasks.project_id
                WHERE $vis
                ORDER BY tasks.updated_at DESC, tasks.id DESC
                LIMIT :nombre";
        return array_map([Tache::class, 'depuisLigne'], BDD::lignes($sql, $params));
    }
?>
