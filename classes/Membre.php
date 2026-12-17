<?php
/**
 * Objet Membre
 * -------------
 * Un membre = un utilisateur affecté à un projet, avec son rôle DANS CE PROJET
 * (table project_members). Un même utilisateur peut avoir un rôle différent selon le projet.
 * Les membres sont indépendants des tâches.
 *
 * Même organisation que les autres objets :
 *   - les DONNÉES d'un membre (attributs privés + getters / setters)
 *   - les RÈGLES (validation du rôle, qui peut gérer les membres d'un projet)
 *   - les REQUÊTES SQL (lister les membres d'un projet, ajouter, modifier, retirer)
 */
class Membre
{
    const ROLE_MAX  = 50;                   // taille de la colonne role
    const ROLE_CHEF = 'Chef de projet';     // ce rôle donne le droit de gérer les membres du projet

    // rôles proposés dans le formulaire (on peut aussi en écrire un autre : les rôles sont libres)
    const ROLES_PROPOSES = ['Chef de projet', 'Développeur', 'Designer', 'Testeur',
                            'Responsable communication', 'Collaborateur'];

    // ===================================================================
    //  ATTRIBUTS : une colonne de la table project_members = un attribut
    // ===================================================================
    private $id = null;
    private $projectId = null;
    private $userId = null;
    private $role = '';
    private $createdAt = null;
    private $username = '';         // vient de la jointure avec users (pas une colonne de project_members)

    // nouveau membre (pas encore en base)
    public function __construct($projectId = null, $userId = null, $role = '')
    {
        $this->projectId = $projectId !== null ? (int)$projectId : null;
        $this->userId = $userId !== null ? (int)$userId : null;
        $this->setRole($role);
    }

    // construit un objet Membre à partir d'une ligne SQL
    public static function depuisLigne($ligne)
    {
        $m = new Membre($ligne['project_id'], $ligne['user_id'], $ligne['role']);
        $m->id = (int)$ligne['id'];
        $m->createdAt = $ligne['created_at'] ?? null;
        $m->username = $ligne['username'] ?? '';
        return $m;
    }

    // ===================================================================
    //  RÈGLES
    // ===================================================================

    // renvoie la liste des erreurs (vide = tout est bon)
    public function valider()
    {
        $erreurs = [];
        if ($this->role === '') {
            $erreurs[] = 'Le rôle est obligatoire';
        } elseif (mb_strlen($this->role) > self::ROLE_MAX) {
            $erreurs[] = 'Le rôle doit faire '.self::ROLE_MAX.' caractères maximum';
        } elseif (preg_match('/[\x{10000}-\x{10FFFF}]/u', $this->role) !== 0) {
            // emojis refusés (la table est en utf8 3 octets) ; preg_match renvoie false si le texte n'est pas de l'UTF-8 valide
            $erreurs[] = 'Le rôle contient des caractères non autorisés';
        }
        return $erreurs;
    }

    // ce membre est-il chef de projet ? (sans tenir compte des majuscules ni des espaces autour)
    public function estChef()
    {
        return mb_strtolower($this->role) === mb_strtolower(self::ROLE_CHEF);
    }

    // l'utilisateur peut-il ajouter / modifier / retirer les membres de ce projet ?
    // oui s'il est admin, ou chef de projet de CE projet
    public static function peutGerer($utilisateur, $projectId)
    {
        if ($utilisateur->estAdmin()) {
            return true;
        }
        $membre = self::trouverDansProjet($projectId, $utilisateur->getId());
        return $membre !== null && $membre->estChef();
    }

    // initiales affichées dans la pastille à la place d'une photo ("gestionProjet" -> "GE", "malicia_user" -> "MU")
    public function getInitiales()
    {
        $morceaux = preg_split('/[._\-\s]+/', $this->username, -1, PREG_SPLIT_NO_EMPTY);
        if (count($morceaux) >= 2) {
            $initiales = mb_substr($morceaux[0], 0, 1).mb_substr($morceaux[1], 0, 1);
        } else {
            $initiales = mb_substr($this->username, 0, 2);
        }
        return mb_strtoupper($initiales);
    }

    // ===================================================================
    //  BASE DE DONNÉES
    // ===================================================================

    // READ : les membres d'UN projet (jamais ceux d'un autre), chefs de projet en premier puis par nom
    public static function parProjet($projectId)
    {
        $sql = "SELECT project_members.*, users.username
                FROM project_members
                JOIN users ON users.id = project_members.user_id
                WHERE project_members.project_id = :projet
                ORDER BY (project_members.role = :chef) DESC, users.username";
        $membres = [];
        foreach (BDD::lignes($sql, ['projet' => (int)$projectId, 'chef' => self::ROLE_CHEF]) as $ligne) {
            $membres[] = self::depuisLigne($ligne);
        }
        return $membres;
    }

    // READ : un membre par son id, ou null
    public static function trouver($id)
    {
        if (!is_scalar($id) || !ctype_digit((string)$id)) {
            return null;
        }
        $ligne = BDD::ligne("SELECT project_members.*, users.username
                             FROM project_members
                             JOIN users ON users.id = project_members.user_id
                             WHERE project_members.id = :id", ['id' => (int)$id]);
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    // READ : la ligne de membre d'un utilisateur dans un projet, ou null s'il n'en fait pas partie
    public static function trouverDansProjet($projectId, $userId)
    {
        $ligne = BDD::ligne("SELECT * FROM project_members WHERE project_id = :projet AND user_id = :user",
                            ['projet' => (int)$projectId, 'user' => (int)$userId]);
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    // nombre de chefs de projet (pour ne pas retirer le dernier)
    public static function nbChefs($projectId)
    {
        return (int)BDD::valeur("SELECT COUNT(*) FROM project_members WHERE project_id = :projet AND role = :chef",
                                ['projet' => (int)$projectId, 'chef' => self::ROLE_CHEF]);
    }

    // les utilisateurs qui ne sont PAS encore membres du projet (liste du formulaire d'ajout)
    // renvoie un tableau d'objets User
    public static function utilisateursDisponibles($projectId)
    {
        $sql = "SELECT users.id, users.username, users.role_id
                FROM users
                WHERE users.id NOT IN (SELECT user_id FROM project_members WHERE project_id = :projet)
                ORDER BY users.username";
        $users = [];
        foreach (BDD::lignes($sql, ['projet' => (int)$projectId]) as $ligne) {
            $users[] = User::depuisLigne($ligne);
        }
        return $users;
    }

    // rôles à proposer pour ce projet : ceux de la liste + ceux déjà utilisés dans le projet
    public static function rolesDuProjet($projectId)
    {
        $roles = self::ROLES_PROPOSES;
        foreach (BDD::lignes("SELECT DISTINCT role FROM project_members WHERE project_id = :projet ORDER BY role",
                             ['projet' => (int)$projectId]) as $ligne) {
            if (!in_array($ligne['role'], $roles, true)) {
                $roles[] = $ligne['role'];
            }
        }
        return $roles;
    }

    // CREATE : ajoute le membre, renvoie son id
    // (vérifier avant avec trouverDansProjet() qu'il n'est pas déjà membre)
    public function ajouter()
    {
        BDD::requete("INSERT INTO project_members (project_id, user_id, role) VALUES (:projet, :user, :role)",
                     ['projet' => $this->projectId, 'user' => $this->userId, 'role' => $this->role]);
        $this->id = BDD::dernierId();
        return $this->id;
    }

    // UPDATE : change le rôle
    public function modifierRole()
    {
        BDD::requete("UPDATE project_members SET role = :role WHERE id = :id",
                     ['role' => $this->role, 'id' => $this->id]);
    }

    // DELETE : retire le membre du projet (ses tâches ne sont pas touchées)
    public function retirer()
    {
        BDD::requete("DELETE FROM project_members WHERE id = :id", ['id' => $this->id]);
    }

    // ===================================================================
    //  GETTERS / SETTERS
    // ===================================================================
    public function getId()        { return $this->id; }
    public function getProjectId() { return $this->projectId; }
    public function getUserId()    { return $this->userId; }
    public function getRole()      { return $this->role; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getUsername()  { return $this->username; }

    // espaces en trop retirés ; un tableau envoyé par un formulaire trafiqué devient ''
    public function setRole($role)
    {
        $this->role = is_string($role) ? trim(preg_replace('/\s+/u', ' ', $role) ?? '') : '';
        // "chef de projet" écrit en minuscules -> même orthographe partout
        if ($this->estChef()) {
            $this->role = self::ROLE_CHEF;
        }
    }
}
?>
