<?php
/**
 * Objet Tâche
 * ------------
 * Reprend tout ce qui concernait les tâches dans include/tasks.php, rangé dans une classe :
 *   - les DONNÉES d'une tâche (attributs privés + getters / setters)
 *   - les RÈGLES MÉTIER (statuts, priorités, date de début, validation)
 *   - les REQUÊTES SQL (ajouter, trouver, lister, modifier, supprimer)
 *
 * Pour l'instant les méthodes qui parlent à la base reçoivent $pdo en paramètre.
 * Quand on créera l'objet BDD, on remplacera $pdo par cet objet, sans changer le reste.
 * Quand on créera l'objet User, isAdmin() et $_SESSION seront remplacés par un User.
 * Une tâche appartient à un projet (objet Projet) grâce à l'attribut $projectId.
 */
class Tache
{
    // ===================================================================
    //  CONSTANTES : valeurs autorisées (utilisées partout dans le site)
    // ===================================================================

    // statut en base => texte affiché (ordre = cycle de vie, aussi utilisé pour le tri)
    const STATUTS = [
        'new'       => 'Nouveau',
        'doing'     => 'En cours',
        'waiting'   => 'En attente',
        'done'      => 'Terminé',
        'abandoned' => 'Abandonné',
    ];

    const PRIORITES = [1 => 'Basse', 2 => 'Normale', 3 => 'Haute'];

    const TITRE_MAX = 150;      // taille de la colonne title en base

    // [E6] LISTE BLANCHE des tris : valeur dans l'URL (?sort=...) => vraie colonne SQL
    // un nom de colonne ne peut pas être un paramètre ":xxx", donc on n'écrit JAMAIS la valeur de l'URL dans le SQL
    const COLONNES_TRI = [
        'id'     => 'tasks.id',
        'debut'  => 'tasks.start_date',
        'statut' => 'tasks.status',
    ];

    // ===================================================================
    //  ATTRIBUTS : une colonne de la table tasks = un attribut
    // ===================================================================
    private $id = null;
    private $userId = null;         // propriétaire de la tâche (deviendra un objet User plus tard)
    private $projectId = null;      // projet de la tâche (id de la table projects) ou null
    private $title = '';
    private $description = '';
    private $status = 'new';
    private $priority = 2;
    private $dueDate = null;        // échéance (AAAA-MM-JJ) ou null
    private $startDate = null;      // date de début, remplie au passage "En cours"
    private $createdAt = null;
    private $updatedAt = null;

    // infos qui viennent des jointures, seulement pour l'affichage
    private $username = null;       // nom du propriétaire
    private $projectName = null;    // nom du projet
    private $numero = null;         // N° affiché sans trous dans la liste

    // nouvelle tâche (pas encore en base)
    public function __construct($userId = null, $title = '', $description = '')
    {
        $this->userId = $userId;
        $this->setTitle($title);
        $this->setDescription($description);
    }

    // construit un objet Tache à partir d'une ligne SQL (tableau associatif)
    public static function depuisLigne($ligne)
    {
        $t = new Tache((int)$ligne['user_id'], $ligne['title'], $ligne['description'] ?? '');
        $t->id = (int)$ligne['id'];
        $t->projectId = $ligne['project_id'] !== null ? (int)$ligne['project_id'] : null;
        $t->status = $ligne['status'];
        $t->priority = (int)$ligne['priority'];
        $t->dueDate = $ligne['due_date'];
        $t->startDate = $ligne['start_date'];
        $t->createdAt = $ligne['created_at'];
        $t->updatedAt = $ligne['updated_at'];
        $t->username = $ligne['username'] ?? null;
        $t->projectName = $ligne['project_name'] ?? null;
        $t->numero = isset($ligne['numero']) ? (int)$ligne['numero'] : null;
        return $t;
    }

    // ===================================================================
    //  RÈGLES MÉTIER
    // ===================================================================

    /**
     * [E6] Change le statut et synchronise la date de début :
     * - "En cours" : la tâche commence -> date du jour (seulement si elle n'en a pas déjà une)
     * - "Nouveau"  : la tâche n'a pas commencé -> pas de date de début
     * - autre statut : on garde la date qu'elle avait
     */
    public function changerStatut($statut)
    {
        if (!array_key_exists($statut, self::STATUTS)) {
            $statut = 'new';                                // valeur inconnue -> "Nouveau" (comme avant)
        }
        $this->status = $statut;
        if ($statut === 'doing' && $this->startDate === null) {
            $this->startDate = date('Y-m-d H:i:s');
        } elseif ($statut === 'new') {
            $this->startDate = null;
        }
    }

    // vérifie les données avant d'enregistrer : renvoie la liste des erreurs (vide = tout est bon)
    public function valider()
    {
        $erreurs = [];
        if ($this->title === '') {
            $erreurs[] = 'Le titre est obligatoire';
        } elseif (mb_strlen($this->title) > self::TITRE_MAX) {
            $erreurs[] = 'Le titre doit faire '.self::TITRE_MAX.' caractères maximum';
        }
        return $erreurs;
    }

    // seul le propriétaire peut modifier / supprimer la tâche (l'admin peut juste la voir)
    public function estProprietaire($userId)
    {
        return $this->userId == $userId;
    }

    // ===================================================================
    //  BASE DE DONNÉES : créer, lire, modifier, supprimer (CRUD)
    // ===================================================================

    // CREATE : enregistre une nouvelle tâche, renvoie son id
    public function ajouter($pdo)
    {
        $sql = "INSERT INTO tasks (user_id, project_id, title, description) VALUES (:user_id, :project_id, :title, :description)";
        $req = $pdo->prepare($sql);
        $req->execute([
            'user_id'     => $this->userId,
            'project_id'  => $this->projectId,
            'title'       => $this->title,
            'description' => $this->description,
        ]);
        $this->id = (int)$pdo->lastInsertId();
        return $this->id;
    }

    // UPDATE : enregistre les modifications (seulement si $userId est le propriétaire)
    public function modifier($pdo, $userId)
    {
        $sql = "UPDATE tasks SET project_id = :project_id, title = :title, description = :description, status = :status,
                priority = :priority, due_date = :due_date, start_date = :start_date
                WHERE id = :id AND user_id = :user_id";
        $req = $pdo->prepare($sql);
        $req->execute([
            'project_id'  => $this->projectId,
            'title'       => $this->title,
            'description' => $this->description,
            'status'      => $this->status,
            'priority'    => $this->priority,
            'due_date'    => $this->dueDate,
            'start_date'  => $this->startDate,
            'id'          => $this->id,
            'user_id'     => $userId,
        ]);
    }

    // DELETE : on vérifie aussi le user_id pour ne pas supprimer la tâche de quelqu'un d'autre
    public static function supprimer($pdo, $id, $userId)
    {
        $sql = "DELETE FROM tasks WHERE id = :id AND user_id = :user_id";
        $req = $pdo->prepare($sql);
        $req->execute(['id' => $id, 'user_id' => $userId]);
    }

    // READ : une tâche (avec le nom du propriétaire), ou null
    // l'admin peut voir toutes les tâches, les autres seulement les leurs
    public static function trouver($pdo, $id, $userId, $estAdmin)
    {
        $sql = "SELECT tasks.*, users.username, projects.name AS project_name
                FROM tasks
                JOIN users ON users.id = tasks.user_id
                LEFT JOIN projects ON projects.id = tasks.project_id
                WHERE tasks.id = :id";
        $params = ['id' => $id];
        if (!$estAdmin) {
            $sql .= " AND tasks.user_id = :user_id";
            $params['user_id'] = $userId;
        }
        $req = $pdo->prepare($sql);
        $req->execute($params);
        $ligne = $req->fetch();
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    // ===================================================================
    //  LISTE : filtres cumulatifs + tri + pagination (reprise de l'E6)
    // ===================================================================

    // [E6] construction du WHERE commune au comptage et à l'affichage (mêmes filtres, mêmes droits)
    // $filtres peut contenir : project_id, priority, status, user_id (admin seulement), date_from, date_to
    private static function construireWhere($filtres, $userId, $estAdmin)
    {
        $where = " WHERE 1 = 1";
        $params = [];

        if (!$estAdmin) {
            $where .= " AND tasks.user_id = :me";               // un utilisateur ne voit que ses tâches
            $params['me'] = $userId;
        } elseif (!empty($filtres['user_id'])) {
            $where .= " AND tasks.user_id = :user_id";          // l'admin peut filtrer par personne
            $params['user_id'] = $filtres['user_id'];
        }
        if (!empty($filtres['project_id'])) {
            $where .= " AND tasks.project_id = :project_id";    // liste déroulante des projets
            $params['project_id'] = $filtres['project_id'];
        }
        if (!empty($filtres['priority'])) {
            $where .= " AND tasks.priority = :priority";
            $params['priority'] = $filtres['priority'];
        }
        if (!empty($filtres['status'])) {
            $where .= " AND tasks.status = :status";
            $params['status'] = $filtres['status'];
        }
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

    // [E6] nombre total de tâches qui correspondent aux filtres (pour calculer le nombre de pages)
    public static function compter($pdo, $filtres, $userId, $estAdmin)
    {
        [$where, $params] = self::construireWhere($filtres, $userId, $estAdmin);
        $req = $pdo->prepare("SELECT COUNT(*) FROM tasks JOIN users ON users.id = tasks.user_id".$where);
        $req->execute($params);
        return (int)$req->fetchColumn();
    }

    // [E6] une page de tâches filtrées et triées : renvoie un tableau d'objets Tache
    public static function lister($pdo, $filtres, $userId, $estAdmin, $tri = 'id', $sens = 'asc', $limit = 10, $offset = 0)
    {
        [$where, $params] = self::construireWhere($filtres, $userId, $estAdmin);

        $colonne = self::COLONNES_TRI[$tri] ?? 'tasks.id';     // valeur inconnue -> tri par défaut
        $sens = $sens === 'desc' ? 'DESC' : 'ASC';

        // N° AFFICHÉ SANS TROUS : nombre de tâches visibles dont l'id est <= à celui de la tâche
        // (on ne modifie JAMAIS les id : c'est la clé primaire, les commentaires y sont rattachés)
        $numero = "(SELECT COUNT(*) FROM tasks AS t2 WHERE t2.id <= tasks.id";
        if (!$estAdmin) {
            $numero .= " AND t2.user_id = :me_numero";
            $params['me_numero'] = $userId;                     // un paramètre ne peut servir qu'une fois
        }
        // quand un projet est choisi, la numérotation repart de 1 dans ce projet
        if (!empty($filtres['project_id'])) {
            $numero .= " AND t2.project_id = :projet_numero";
            $params['projet_numero'] = $filtres['project_id'];
        }
        $numero .= ")";

        $sql = "SELECT tasks.*, users.username, projects.name AS project_name, $numero AS numero
                FROM tasks
                JOIN users ON users.id = tasks.user_id
                LEFT JOIN projects ON projects.id = tasks.project_id".$where;
        if ($colonne === 'tasks.start_date') {
            // les tâches pas encore commencées sont toujours à la fin
            $sql .= " ORDER BY tasks.start_date IS NULL, tasks.start_date $sens, tasks.id $sens";
        } else {
            // tri secondaire sur l'id : ordre stable d'une page à l'autre
            $sql .= " ORDER BY $colonne $sens, tasks.id $sens";
        }
        $sql .= " LIMIT :limit OFFSET :offset";

        $req = $pdo->prepare($sql);
        foreach ($params as $nom => $valeur) {
            $req->bindValue(':'.$nom, $valeur);
        }
        $req->bindValue(':limit', (int)$limit, PDO::PARAM_INT);   // LIMIT / OFFSET : des entiers
        $req->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $req->execute();

        $taches = [];
        foreach ($req->fetchAll() as $ligne) {
            $taches[] = self::depuisLigne($ligne);
        }
        return $taches;
    }

    // les personnes qui ont au moins une tâche (liste du filtre "Personne" de l'admin)
    // (ira dans l'objet User quand il existera)
    public static function proprietaires($pdo)
    {
        $sql = "SELECT DISTINCT users.id, users.username
                FROM users
                JOIN tasks ON tasks.user_id = users.id
                ORDER BY users.username";
        return $pdo->query($sql)->fetchAll();
    }

    // ===================================================================
    //  GETTERS / SETTERS
    // ===================================================================
    public function getId()          { return $this->id; }
    public function getUserId()      { return $this->userId; }
    public function getProjectId()   { return $this->projectId; }
    public function getProjectName() { return $this->projectName; }
    public function getTitle()       { return $this->title; }
    public function getDescription() { return $this->description; }
    public function getStatus()      { return $this->status; }
    public function getPriority()    { return $this->priority; }
    public function getDueDate()     { return $this->dueDate; }
    public function getStartDate()   { return $this->startDate; }
    public function getCreatedAt()   { return $this->createdAt; }
    public function getUpdatedAt()   { return $this->updatedAt; }
    public function getUsername()    { return $this->username; }
    public function getNumero()      { return $this->numero; }

    // textes affichés
    public function getStatutLabel()   { return self::STATUTS[$this->status] ?? $this->status; }
    public function getPrioriteLabel() { return self::PRIORITES[$this->priority] ?? $this->priority; }

    public function setTitle($title)             { $this->title = trim((string)$title); }
    public function setDescription($description) { $this->description = (string)$description; }

    // on passe un objet Projet (déjà vérifié en base avec Projet::trouver) ou null = pas de projet
    public function setProjet($projet)
    {
        $this->projectId = $projet ? $projet->getId() : null;
        $this->projectName = $projet ? $projet->getName() : null;
    }

    // priorité inconnue -> Normale (comme avant)
    public function setPriority($priority)
    {
        $this->priority = array_key_exists((int)$priority, self::PRIORITES) ? (int)$priority : 2;
    }

    // date vide ou invalide -> pas d'échéance (comme avant) ; sinon une vraie date AAAA-MM-JJ
    public function setDueDate($date)
    {
        $this->dueDate = null;
        if (!empty($date)) {
            $d = DateTime::createFromFormat('Y-m-d', $date);
            if ($d && $d->format('Y-m-d') === $date) {
                $this->dueDate = $date;
            }
        }
    }
}
?>
