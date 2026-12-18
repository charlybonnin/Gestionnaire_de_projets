<?php
/**
 * Objet Tâche
 * ------------
 * Reprend tout ce qui concernait les tâches dans include/tasks.php, rangé dans une classe :
 *   - les DONNÉES d'une tâche (attributs privés + getters / setters)
 *   - les RÈGLES MÉTIER (statuts, priorités, date de début, validation)
 *   - les REQUÊTES SQL (ajouter, trouver, lister, modifier, supprimer)
 *
 * Les requêtes passent par l'objet BDD, et l'utilisateur connecté est un objet User
 * (il remplace $_SESSION['id'] et la fonction isAdmin()).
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
        'id'       => 'tasks.id',
        'titre'    => 'tasks.title',
        'projet'   => 'projects.name',
        'priorite' => 'tasks.priority',
        'statut'   => 'tasks.status',          // ENUM : trié dans l'ordre du cycle de vie
        'debut'    => 'tasks.start_date',
        'echeance' => 'tasks.due_date',
    ];
    // colonnes qui peuvent être vides : les tâches sans valeur sont toujours à la fin
    const COLONNES_TRI_NULLABLES = ['projects.name', 'tasks.start_date', 'tasks.due_date'];

    // statuts "fermés" : une tâche terminée ou abandonnée n'est jamais en retard
    const STATUTS_FERMES = ['done', 'abandoned'];

    // filtre ?echeance=... : tâches en retard, ou à rendre dans les 7 jours
    const FILTRES_ECHEANCE = ['retard' => 'En retard', 'semaine' => 'Échéance sous 7 jours'];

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

    // l'échéance ne peut pas être avant la date de début (vérifié à la création, voir sendTask.php)
    public function validerDates()
    {
        if ($this->startDate !== null && $this->dueDate !== null
            && substr($this->startDate, 0, 10) > $this->dueDate) {     // AAAA-MM-JJ : comparable comme du texte
            return ["L'échéance doit être le même jour ou après la date de début"];
        }
        return [];
    }

    // échéance dépassée alors que la tâche n'est ni terminée ni abandonnée
    public function estEnRetard()
    {
        return $this->dueDate !== null && $this->dueDate < date('Y-m-d')
            && !in_array($this->status, self::STATUTS_FERMES, true);
    }

    // seul le propriétaire peut modifier / supprimer la tâche (l'admin peut juste la voir)
    public function estProprietaire($utilisateur)
    {
        return $this->userId === $utilisateur->getId();
    }

    // ===================================================================
    //  BASE DE DONNÉES : créer, lire, modifier, supprimer (CRUD)
    //  toutes les requêtes passent par l'objet BDD (requêtes préparées)
    // ===================================================================

    // CREATE : enregistre une nouvelle tâche, renvoie son id
    public function ajouter()
    {
        $sql = "INSERT INTO tasks (user_id, project_id, title, description, status, priority, start_date, due_date)
                VALUES (:user_id, :project_id, :title, :description, :status, :priority, :start_date, :due_date)";
        BDD::requete($sql, [
            'user_id'     => $this->userId,
            'project_id'  => $this->projectId,
            'title'       => $this->title,
            'description' => $this->description,
            'status'      => $this->status,
            'priority'    => $this->priority,
            'start_date'  => $this->startDate,
            'due_date'    => $this->dueDate,
        ]);
        $this->id = BDD::dernierId();
        return $this->id;
    }

    // UPDATE : enregistre les modifications (seulement si $utilisateur est le propriétaire)
    public function modifier($utilisateur)
    {
        $sql = "UPDATE tasks SET project_id = :project_id, title = :title, description = :description, status = :status,
                priority = :priority, due_date = :due_date, start_date = :start_date
                WHERE id = :id AND user_id = :user_id";
        BDD::requete($sql, [
            'project_id'  => $this->projectId,
            'title'       => $this->title,
            'description' => $this->description,
            'status'      => $this->status,
            'priority'    => $this->priority,
            'due_date'    => $this->dueDate,
            'start_date'  => $this->startDate,
            'id'          => $this->id,
            'user_id'     => $utilisateur->getId(),
        ]);
    }

    // DELETE : on vérifie aussi le user_id pour ne pas supprimer la tâche de quelqu'un d'autre
    public static function supprimer($id, $utilisateur)
    {
        BDD::requete("DELETE FROM tasks WHERE id = :id AND user_id = :user_id",
                     ['id' => $id, 'user_id' => $utilisateur->getId()]);
    }

    // READ : une tâche (avec le nom du propriétaire et du projet), ou null
    // l'admin peut voir toutes les tâches, les autres seulement les leurs
    // $adminVoitTout = false : même l'admin ne trouve que ses tâches (utilisé pour modifier)
    public static function trouver($id, $utilisateur, $adminVoitTout = true)
    {
        $sql = "SELECT tasks.*, users.username, projects.name AS project_name
                FROM tasks
                JOIN users ON users.id = tasks.user_id
                LEFT JOIN projects ON projects.id = tasks.project_id
                WHERE tasks.id = :id";
        $params = ['id' => $id];
        if (!($adminVoitTout && $utilisateur->estAdmin())) {
            $sql .= " AND tasks.user_id = :user_id";
            $params['user_id'] = $utilisateur->getId();
        }
        $ligne = BDD::ligne($sql, $params);
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    // ===================================================================
    //  LISTE : filtres cumulatifs + tri + pagination (reprise de l'E6)
    // ===================================================================

    // [E6] construction du WHERE commune au comptage et à l'affichage (mêmes filtres, mêmes droits)
    // $filtres peut contenir : project_id, priority, status, user_id (admin seulement), date_from, date_to
    private static function construireWhere($filtres, $utilisateur)
    {
        $where = " WHERE 1 = 1";
        $params = [];

        if (!$utilisateur->estAdmin()) {
            $where .= " AND tasks.user_id = :me";               // un utilisateur ne voit que ses tâches
            $params['me'] = $utilisateur->getId();
        } elseif (!empty($filtres['user_id'])) {
            $where .= " AND tasks.user_id = :user_id";          // l'admin peut filtrer par personne
            $params['user_id'] = $filtres['user_id'];
        }
        if (($filtres['project_id'] ?? '') === 'aucun') {
            $where .= " AND tasks.project_id IS NULL";          // tâches rattachées à aucun projet
        } elseif (!empty($filtres['project_id'])) {
            $where .= " AND tasks.project_id = :project_id";    // liste déroulante des projets
            $params['project_id'] = $filtres['project_id'];
        }
        if (($filtres['echeance'] ?? '') !== '') {
            // en retard : échéance passée ; semaine : échéance entre aujourd'hui et dans 7 jours
            // dans les deux cas la tâche est encore ouverte (ni terminée ni abandonnée)
            $where .= " AND tasks.status NOT IN ('done', 'abandoned')";
            if ($filtres['echeance'] === 'retard') {
                $where .= " AND tasks.due_date < :aujourdhui";
            } else {
                $where .= " AND tasks.due_date BETWEEN :aujourdhui AND :dans7jours";
                $params['dans7jours'] = date('Y-m-d', strtotime('+7 days'));
            }
            $params['aujourdhui'] = date('Y-m-d');
        }
        if (!empty($filtres['ouvertes'])) {
            $where .= " AND tasks.status NOT IN ('done', 'abandoned')";   // tâches encore à faire
        }
        if (!empty($filtres['commentaires'])) {
            $where .= " AND EXISTS (SELECT 1 FROM comments WHERE comments.task_id = tasks.id)";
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
    public static function compter($filtres, $utilisateur)
    {
        [$where, $params] = self::construireWhere($filtres, $utilisateur);
        return (int)BDD::valeur("SELECT COUNT(*) FROM tasks JOIN users ON users.id = tasks.user_id".$where, $params);
    }

    // [E6] une page de tâches filtrées et triées : renvoie un tableau d'objets Tache
    public static function lister($filtres, $utilisateur, $tri = 'id', $sens = 'asc', $limit = 10, $offset = 0)
    {
        [$where, $params] = self::construireWhere($filtres, $utilisateur);

        $colonne = self::COLONNES_TRI[$tri] ?? 'tasks.id';     // valeur inconnue -> tri par défaut
        $sens = $sens === 'desc' ? 'DESC' : 'ASC';

        // N° AFFICHÉ SANS TROUS : nombre de tâches visibles dont l'id est <= à celui de la tâche
        // (on ne modifie JAMAIS les id : c'est la clé primaire, les commentaires y sont rattachés)
        $numero = "(SELECT COUNT(*) FROM tasks AS t2 WHERE t2.id <= tasks.id";
        if (!$utilisateur->estAdmin()) {
            $numero .= " AND t2.user_id = :me_numero";
            $params['me_numero'] = $utilisateur->getId();       // un paramètre ne peut servir qu'une fois
        }
        // quand un projet est choisi, la numérotation repart de 1 dans ce projet
        if (($filtres['project_id'] ?? '') === 'aucun') {
            $numero .= " AND t2.project_id IS NULL";
        } elseif (!empty($filtres['project_id'])) {
            $numero .= " AND t2.project_id = :projet_numero";
            $params['projet_numero'] = $filtres['project_id'];
        }
        $numero .= ")";

        $sql = "SELECT tasks.*, users.username, projects.name AS project_name, $numero AS numero
                FROM tasks
                JOIN users ON users.id = tasks.user_id
                LEFT JOIN projects ON projects.id = tasks.project_id".$where;
        if (in_array($colonne, self::COLONNES_TRI_NULLABLES, true)) {
            // sans projet / pas encore commencée / sans échéance : toujours à la fin
            $sql .= " ORDER BY $colonne IS NULL, $colonne $sens, tasks.id $sens";
        } else {
            // tri secondaire sur l'id : ordre stable d'une page à l'autre
            $sql .= " ORDER BY $colonne $sens, tasks.id $sens";
        }
        $sql .= " LIMIT :limit OFFSET :offset";
        $params['limit'] = (int)$limit;                         // des entiers : BDD les envoie comme entiers
        $params['offset'] = (int)$offset;

        $taches = [];
        foreach (BDD::lignes($sql, $params) as $ligne) {
            $taches[] = self::depuisLigne($ligne);
        }
        return $taches;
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
        $this->dueDate = self::dateValide($date);
    }

    // date de début choisie dans le formulaire (AAAA-MM-JJ) ; vide ou invalide -> on ne change rien
    public function setStartDate($date)
    {
        $date = self::dateValide($date);
        if ($date !== null) {
            $this->startDate = $date.' 00:00:00';     // colonne DATETIME
        }
    }

    // renvoie la date si c'est une vraie date AAAA-MM-JJ (pas de 31/02...), sinon null
    public static function dateValide($date)
    {
        if (!is_string($date) || $date === '') {
            return null;
        }
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return ($d && $d->format('Y-m-d') === $date) ? $date : null;
    }
}
?>
