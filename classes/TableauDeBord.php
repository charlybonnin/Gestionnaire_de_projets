<?php
/**
 * Objet TableauDeBord
 * --------------------
 * Toutes les requêtes du tableau de bord (dashboard.php), pour UN utilisateur connecté.
 * Les chiffres sont recalculés à chaque affichage à partir de la base : ils suivent donc
 * automatiquement les créations, modifications et suppressions de projets et de tâches.
 *
 * Règles d'accès (pour tout le monde, administrateur compris) :
 *   - projets affichés : UNIQUEMENT ceux dont l'utilisateur est membre (table project_members)
 *   - tâches affichées : celles de ces projets
 *   - une tâche est « attribuée » à la personne de la colonne tasks.user_id.
 * Les autres pages (liste, détail) gardent leurs propres règles : le tableau de bord ne les remplace pas.
 *
 * Comme les autres objets, les requêtes passent par BDD (requêtes préparées).
 */
class TableauDeBord
{
    // statut d'un projet, déduit de ses tâches (il n'y a pas de colonne "statut" dans la table projects)
    const STATUTS_PROJET = ['en_cours' => 'En cours', 'en_attente' => 'En attente', 'termine' => 'Terminé'];

    private $utilisateur;           // objet User connecté

    public function __construct($utilisateur)
    {
        $this->utilisateur = $utilisateur;
    }

    // ===================================================================
    //  CONDITIONS D'ACCÈS (morceaux de WHERE + paramètres)
    //  un même paramètre ":xxx" ne peut servir qu'une fois : $suffixe rend les noms uniques
    // ===================================================================

    // condition "l'utilisateur est membre de ce projet" sur la colonne $colonne (ex : projects.id)
    private function projetAccessible($colonne, $suffixe)
    {
        return ["$colonne IN (SELECT project_id FROM project_members WHERE user_id = :membre_$suffixe)",
                ["membre_$suffixe" => $this->utilisateur->getId()]];
    }

    // condition "cette tâche est affichée" : elle appartient à un projet dont l'utilisateur est membre
    // (une tâche sans projet n'est liée à aucun projet : elle reste visible dans la liste des tâches habituelle)
    private function tacheVisible($suffixe)
    {
        return $this->projetAccessible('tasks.project_id', $suffixe);
    }

    // ===================================================================
    //  1. CARTES STATISTIQUES
    // ===================================================================
    public function statistiques()
    {
        [$accessible, $params] = $this->projetAccessible('projects.id', 'p');
        $projets = (int)BDD::valeur("SELECT COUNT(*) FROM projects WHERE $accessible", $params);

        // une seule requête pour les 3 chiffres sur les tâches (SUM d'une condition = nombre de lignes où elle est vraie)
        [$visible, $params] = $this->tacheVisible('t');
        $params['moi1'] = $this->utilisateur->getId();
        $params['moi2'] = $this->utilisateur->getId();
        $ligne = BDD::ligne("SELECT COUNT(*) AS taches,
                    SUM(tasks.user_id = :moi1 AND tasks.status NOT IN ('done', 'abandoned')) AS a_realiser,
                    SUM(tasks.user_id = :moi2 AND tasks.status = 'done') AS terminees
                FROM tasks WHERE $visible", $params);

        return [
            'projets'    => $projets,
            'taches'     => (int)$ligne['taches'],
            'a_realiser' => (int)$ligne['a_realiser'],     // SUM() vaut NULL s'il n'y a aucune tâche -> 0
            'terminees'  => (int)$ligne['terminees'],
        ];
    }

    // ===================================================================
    //  2. MES PROJETS : une ligne par projet accessible, avec le rôle et l'avancement
    // ===================================================================
    public function projets()
    {
        [$accessible, $params] = $this->projetAccessible('projects.id', 'p');
        $params['moi'] = $this->utilisateur->getId();
        $sql = "SELECT projects.id, projects.name, projects.description, project_members.role,
                       COUNT(tasks.id) AS total,
                       SUM(tasks.status = 'done') AS terminees,
                       SUM(tasks.status = 'abandoned') AS abandonnees,
                       SUM(tasks.status = 'doing') AS en_cours
                FROM projects
                LEFT JOIN project_members ON project_members.project_id = projects.id AND project_members.user_id = :moi
                LEFT JOIN tasks ON tasks.project_id = projects.id
                WHERE $accessible
                GROUP BY projects.id, projects.name, projects.description, project_members.role
                ORDER BY projects.name";

        $projets = [];
        foreach (BDD::lignes($sql, $params) as $ligne) {
            $total = (int)$ligne['total'];
            $terminees = (int)$ligne['terminees'];
            $abandonnees = (int)$ligne['abandonnees'];
            $aFaire = $total - $abandonnees;                    // les tâches abandonnées ne comptent pas dans l'avancement
            $projets[] = [
                'id'          => (int)$ligne['id'],
                'nom'         => $ligne['name'],
                'description' => (string)$ligne['description'],
                'role'        => (string)$ligne['role'],          // toujours rempli : on n'affiche que ses projets
                'total'       => $total,
                'terminees'   => $terminees,
                'pourcent'    => $aFaire > 0 ? (int)round($terminees * 100 / $aFaire) : 0,
                'statut'      => self::statutProjet($total, $terminees + $abandonnees, $terminees + (int)$ligne['en_cours']),
            ];
        }
        return $projets;
    }

    /**
     * Statut d'un projet d'après ses tâches :
     *   - Terminé    : il a des tâches et elles sont toutes terminées ou abandonnées
     *   - En cours   : au moins une tâche est commencée (En cours) ou terminée
     *   - En attente : pas encore de tâche, ou aucune n'a commencé
     */
    public static function statutProjet($total, $fermees, $commencees)
    {
        if ($total > 0 && $fermees == $total) {
            return 'termine';
        }
        return $commencees > 0 ? 'en_cours' : 'en_attente';
    }

    // ===================================================================
    //  3. TOUTES MES TÂCHES : tâches visibles, les plus urgentes en premier
    // ===================================================================

    /**
     * $filtres : 'projet' (id d'un projet dont il est membre), 'statut' (clé de Tache::STATUTS), 'recherche' (texte),
     *            'moi' (true = seulement les tâches attribuées à l'utilisateur)
     * Renvoie un tableau d'objets Tache (avec le nom du projet et de la personne attribuée).
     */
    public function taches($filtres)
    {
        [$visible, $params] = $this->tacheVisible('t');
        $sql = "SELECT tasks.*, users.username, projects.name AS project_name
                FROM tasks
                JOIN users ON users.id = tasks.user_id
                LEFT JOIN projects ON projects.id = tasks.project_id
                WHERE $visible";

        if (!empty($filtres['projet'])) {
            $sql .= " AND tasks.project_id = :projet";
            $params['projet'] = (int)$filtres['projet'];
        }
        if (!empty($filtres['statut'])) {
            $sql .= " AND tasks.status = :statut";
            $params['statut'] = $filtres['statut'];
        }
        if (!empty($filtres['moi'])) {
            $sql .= " AND tasks.user_id = :moi";
            $params['moi'] = $this->utilisateur->getId();
        }
        if (($filtres['recherche'] ?? '') !== '') {
            // recherche dans le nom de la tâche ; on neutralise les caractères spéciaux de LIKE (% _ \)
            // pour que « 100% » cherche vraiment « 100% » et pas « 100 suivi de n'importe quoi »
            $sql .= " AND tasks.title LIKE :recherche";
            $params['recherche'] = '%'.addcslashes($filtres['recherche'], '%_\\').'%';
        }

        // tri : d'abord les tâches encore à faire, par date limite (les plus proches / dépassées en premier),
        // puis celles sans date limite (priorité la plus haute d'abord), et les terminées / abandonnées à la fin
        $sql .= " ORDER BY tasks.status IN ('done', 'abandoned'),
                           tasks.due_date IS NULL,
                           tasks.due_date,
                           tasks.priority DESC,
                           tasks.id";

        return array_map([Tache::class, 'depuisLigne'], BDD::lignes($sql, $params));
    }

    // les projets accessibles (objets Projet) pour la liste déroulante du filtre
    public function listeProjets()
    {
        [$accessible, $params] = $this->projetAccessible('projects.id', 'p');
        return array_map([Projet::class, 'depuisLigne'],
                         BDD::lignes("SELECT * FROM projects WHERE $accessible ORDER BY name", $params));
    }

    // l'utilisateur peut-il ouvrir la page task.php de cette tâche ? (mêmes règles que Tache::trouver)
    public function peutOuvrir($tache)
    {
        return $this->utilisateur->estAdmin() || $tache->estProprietaire($this->utilisateur);
    }
}
?>
