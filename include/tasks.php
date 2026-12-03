<?php
    include("./include/bdd.php");

    function selectAllTasks($pdo){
        $sql = "SELECT * FROM tasks";                   // Ecrit la requête
        $req = $pdo->prepare($sql);                     // Prépare la requête avant envoi
        $req->execute();                                // Execute la requête
        $tasks = $req->fetchAll();                      // Récupération du résultat complet dans un tableau associatif
        
        return $tasks;                                  // retourne le résultat
    }
    function selectTasksByUser($pdo, $user_id){
        $sql = "SELECT * FROM tasks WHERE user_id = :user_id";  // Ecrit la requête
        $req = $pdo->prepare($sql);                             // Prépare la requête avant envoi
        $req->execute(['user_id' => $user_id]);                 // Execute la requête
        $tasks = $req->fetchAll();                              // Récupération du résultat complet dans un tableau associatif

        return $tasks;                                          // retourne le résultat
    }
    function deleteTask($pdo, $id, $user_id){
        // on vérifie aussi le user_id pour pas supprimer la tache de quelqu'un d'autre
        $sql= "DELETE FROM tasks WHERE id = :id AND user_id = :user_id";
        $req = $pdo->prepare($sql);
        $req->execute(['id' => $id, 'user_id' => $user_id]);
    }
    function addTask($pdo, $user_id, $title, $description){
        $sql = "INSERT INTO tasks (user_id, title, description) VALUES (:user_id, :title, :description)";
        $req = $pdo->prepare($sql);
        $req->execute(['user_id' => $user_id, 'title' => $title, 'description' => $description]);
    }
    function selectTaskById($pdo, $id, $user_id){
        // on vérifie le user_id pour pas afficher la tache de quelqu'un d'autre
        $sql = "SELECT * FROM tasks WHERE id = :id AND user_id = :user_id";
        $req = $pdo->prepare($sql);
        $req->execute(['id' => $id, 'user_id' => $user_id]);
        return $req->fetch();                                   // une seule tache (ou false si elle existe pas)
    }
    function updateTask($pdo, $id, $user_id, $title, $description, $status, $priority, $due_date){
        // ===== [E6] DATE DE DÉBUT synchronisée avec le statut =====
        // - "En cours" : la tâche commence -> on met la date du jour (seulement si elle n'en a pas déjà une)
        //                IFNULL(start_date, NOW()) = garde l'ancienne date si elle existe, sinon NOW()
        // - "Nouveau"  : la tâche n'a pas commencé -> pas de date de début (NULL)
        // - autre statut ("En attente", "Terminé", "Abandonné") : on garde la date qu'elle avait
        // sécurité : $status est déjà vérifié avec getStatuts() dans updateTask.php,
        //            et les 3 morceaux de SQL sont écrits ici en dur -> pas d'injection possible
        if ($status === 'doing') {
            $startDate = "IFNULL(start_date, NOW())";
        } elseif ($status === 'new') {
            $startDate = "NULL";
        } else {
            $startDate = "start_date";
        }
        // ===== fin [E6] =====

        // [E6] "start_date = $startDate" ajouté au début du SET
        $sql = "UPDATE tasks SET start_date = $startDate, title = :title, description = :description, status = :status,
                priority = :priority, due_date = :due_date
                WHERE id = :id AND user_id = :user_id";
        $req = $pdo->prepare($sql);
        $req->execute([
            'title' => $title,
            'description' => $description,
            'status' => $status,
            'priority' => $priority,
            'due_date' => $due_date,
            'id' => $id,
            'user_id' => $user_id
        ]);
    }
    // liste des statuts : valeur en base => texte affiché (utilisée partout dans le site)
    function getStatuts(){
        return [
            'new'       => 'Nouveau',
            'doing'     => 'En cours',
            'waiting'   => 'En attente',
            'done'      => 'Terminé',
            'abandoned' => 'Abandonné',
        ];
    }
    // role_id 1 = Administrateur
    function isAdmin(){
        return isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
    }
    function selectAllTasksWithUser($pdo){
        // pour l'admin : toutes les taches avec le nom de leur propriétaire
        $sql = "SELECT tasks.*, users.username
                FROM tasks
                JOIN users ON users.id = tasks.user_id
                ORDER BY users.username, tasks.id";
        $req = $pdo->prepare($sql);
        $req->execute();
        return $req->fetchAll();
    }
    // ===== [E6] FILTRES : construction du WHERE sortie dans sa propre fonction =====
    // avant, ce code était à l'intérieur de selectTasksFiltered().
    // maintenant il sert à DEUX requêtes : compter les taches (pagination) et les afficher
    // -> les filtres et les droits (un utilisateur ne voit que ses taches) sont forcément les mêmes, sans copier-coller
    // $filtres peut contenir : priority, status, user_id (admin seulement), date_from, date_to
    // les filtres sont CUMULATIFS : chaque filtre rempli ajoute un "AND"
    // renvoie [le morceau de SQL, les paramètres]
    function buildTaskWhere($filtres, $user_id){
        $where = " WHERE 1 = 1";                    // 1 = 1 permet d'ajouter les "AND ..." à la suite
        $params = [];

        if (!isAdmin()) {
            // un utilisateur normal ne voit que ses taches
            $where .= " AND tasks.user_id = :me";
            $params['me'] = $user_id;
        } elseif (!empty($filtres['user_id'])) {
            // l'admin peut filtrer par personne
            $where .= " AND tasks.user_id = :user_id";
            $params['user_id'] = $filtres['user_id'];
        }
        if (!empty($filtres['priority'])) {
            $where .= " AND tasks.priority = :priority";
            $params['priority'] = $filtres['priority'];
        }
        if (!empty($filtres['status'])) {
            $where .= " AND tasks.status = :status";
            $params['status'] = $filtres['status'];
        }
        // échéance entre deux dates (on peut remplir une seule des deux)
        if (!empty($filtres['date_from'])) {
            $where .= " AND tasks.due_date >= :date_from";
            $params['date_from'] = $filtres['date_from'];
        }
        if (!empty($filtres['date_to'])) {
            $where .= " AND tasks.due_date <= :date_to";
            $params['date_to'] = $filtres['date_to'];
        }
        return [$where, $params];
    }
    // ===== fin [E6] =====

    // ===== [E6] PAGINATION : nombre total de taches qui correspondent aux filtres =====
    // sert à calculer le nombre de pages : ceil(total / nombre par page)
    function countTasksFiltered($pdo, $filtres, $user_id){
        [$where, $params] = buildTaskWhere($filtres, $user_id);
        $sql = "SELECT COUNT(*) FROM tasks JOIN users ON users.id = tasks.user_id".$where;
        $req = $pdo->prepare($sql);
        $req->execute($params);
        return (int)$req->fetchColumn();
    }
    // ===== fin [E6] =====

    // ===== [E6] TRI : LISTE BLANCHE des tris possibles =====
    // valeur dans l'URL (?sort=...) => vraie colonne SQL
    // un nom de colonne ne peut pas être un paramètre ":xxx" dans une requête préparée,
    // donc on n'écrit JAMAIS la valeur de l'URL dans le SQL : on prend la colonne dans ce tableau
    // (sinon : injection SQL possible avec ?sort=...)
    function getColonnesTri(){
        return [
            'id'     => 'tasks.id',         // trier par N° = trier par id (même ordre, voir "numero" plus bas)
            'debut'  => 'tasks.start_date',
            'statut' => 'tasks.status',     // ENUM : trié dans l'ordre du cycle de vie (Nouveau -> Abandonné)
        ];
    }
    // ===== fin [E6] =====

    // ===== [E6] TRI + PAGINATION : une page de taches filtrées et triées =====
    // nouveaux paramètres :
    //   $tri    : une clé de getColonnesTri() ('id', 'debut' ou 'statut')
    //   $sens   : 'asc' (croissant) ou 'desc' (décroissant)
    //   $limit  : nombre de taches par page (10, 20 ou 30)
    //   $offset : nombre de taches à sauter = (page - 1) * $limit
    function selectTasksFiltered($pdo, $filtres, $user_id, $tri = 'id', $sens = 'asc', $limit = 10, $offset = 0){
        [$where, $params] = buildTaskWhere($filtres, $user_id);

        $colonnes = getColonnesTri();
        $colonne = $colonnes[$tri] ?? 'tasks.id';           // valeur inconnue -> tri par défaut
        $sens = $sens === 'desc' ? 'DESC' : 'ASC';          // seulement ASC ou DESC

        // N° AFFICHÉ SANS TROUS : "numero" = combien de taches visibles ont un id <= à celui de cette tache
        // ex : ids 1, 2, 3, 5, 6 (la 4 a été supprimée) -> numéros 1, 2, 3, 4, 5
        // on ne modifie JAMAIS les id en base : c'est la clé primaire, les commentaires y sont rattachés
        // un utilisateur normal compte seulement SES taches -> ses numéros vont de 1 à son nombre de taches
        $sousRequeteNumero = "(SELECT COUNT(*) FROM tasks AS t2 WHERE t2.id <= tasks.id";
        if (!isAdmin()) {
            $sousRequeteNumero .= " AND t2.user_id = :me_numero";
            $params['me_numero'] = $user_id;        // nom différent de :me (un paramètre ne peut servir qu'une fois)
        }
        $sousRequeteNumero .= ")";

        $sql = "SELECT tasks.*, users.username, $sousRequeteNumero AS numero
                FROM tasks
                JOIN users ON users.id = tasks.user_id".$where;

        // les taches pas encore commencées (sans date de début) sont toujours mises à la fin
        // ("start_date IS NULL" vaut 0 pour les taches commencées, 1 pour les autres -> elles passent après)
        if ($colonne === 'tasks.start_date') {
            $sql .= " ORDER BY tasks.start_date IS NULL, tasks.start_date $sens, tasks.id $sens";
        } else {
            // tri secondaire sur l'id : l'ordre reste stable d'une page à l'autre quand deux taches sont à égalité
            $sql .= " ORDER BY $colonne $sens, tasks.id $sens";
        }
        // pagination : on ne récupère que les taches de la page demandée
        $sql .= " LIMIT :limit OFFSET :offset";

        $req = $pdo->prepare($sql);
        foreach ($params as $nom => $valeur) {
            $req->bindValue(':'.$nom, $valeur);
        }
        // LIMIT et OFFSET doivent être des nombres entiers -> PDO::PARAM_INT
        $req->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $req->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $req->execute();
        return $req->fetchAll();
    }
    // ===== fin [E6] =====
    // les personnes qui ont au moins une tache (pour la liste du filtre "personne")
    function selectTaskOwners($pdo){
        $sql = "SELECT DISTINCT users.id, users.username
                FROM users
                JOIN tasks ON tasks.user_id = users.id
                ORDER BY users.username";
        $req = $pdo->prepare($sql);
        $req->execute();
        return $req->fetchAll();
    }
    function selectTaskForView($pdo, $id, $user_id){
        // l'admin peut voir toutes les taches, les autres seulement les leurs
        $sql = "SELECT tasks.*, users.username
                FROM tasks
                JOIN users ON users.id = tasks.user_id
                WHERE tasks.id = :id";
        $params = ['id' => $id];
        if (!isAdmin()) {
            $sql .= " AND tasks.user_id = :user_id";
            $params['user_id'] = $user_id;
        }
        $req = $pdo->prepare($sql);
        $req->execute($params);
        return $req->fetch();
    }
?>
