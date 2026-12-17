<?php
/**
 * Objet User (utilisateur)
 * -------------------------
 * Reprend ce qui était dans sendLogin.php, sendRegister.php, logout.php et la fonction isAdmin() :
 *   - les DONNÉES d'un utilisateur (attributs privés + getters)
 *   - les RÈGLES (format du login, de l'email, du mot de passe, rôle administrateur)
 *   - les REQUÊTES SQL (trouver, vérifier qu'il n'existe pas déjà, ajouter)
 *   - la SESSION (connecter, savoir qui est connecté, déconnecter)
 */
class User
{
    // ===================================================================
    //  CONSTANTES
    // ===================================================================

    // rôles (table roles)
    const ROLE_ADMIN       = 1;
    const ROLE_UTILISATEUR = 2;

    // règles de l'inscription (les mêmes que dans le formulaire register.php)
    const LOGIN_REGEX      = '/^[A-Za-z0-9._-]{3,50}$/';   // 3 à 50 caractères : lettres, chiffres, . _ -
    const EMAIL_MAX        = 100;                          // taille de la colonne email
    const MOT_DE_PASSE_MIN = 8;

    // ===================================================================
    //  ATTRIBUTS : une colonne de la table users = un attribut
    // ===================================================================
    private $id = null;
    private $username = '';
    private $email = '';
    private $motDePasse = null;     // HASH du mot de passe, jamais le mot de passe en clair
    private $roleId = self::ROLE_UTILISATEUR;
    private $createdAt = null;

    // nouvel utilisateur (pas encore en base)
    public function __construct($username = '', $email = '')
    {
        $this->username = trim((string)$username);
        $this->email = trim((string)$email);
    }

    // construit un objet User à partir d'une ligne SQL
    public static function depuisLigne($ligne)
    {
        $u = new User($ligne['username'], $ligne['email'] ?? '');
        $u->id = (int)$ligne['id'];
        $u->motDePasse = $ligne['password'] ?? null;
        $u->roleId = isset($ligne['role_id']) ? (int)$ligne['role_id'] : self::ROLE_UTILISATEUR;
        $u->createdAt = $ligne['created_at'] ?? null;
        return $u;
    }

    // ===================================================================
    //  RÈGLES
    // ===================================================================

    /**
     * Vérifie les données de l'inscription (le HTML peut être contourné, donc on revérifie ici).
     * Renvoie la liste des erreurs (vide = tout est bon) sous forme de codes,
     * les mêmes que ceux affichés par register.php : 'login', 'email', 'password'.
     */
    public function valider($motDePasseClair)
    {
        $erreurs = [];
        if (!preg_match(self::LOGIN_REGEX, $this->username)) {
            $erreurs[] = 'login';
        }
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL) || strlen($this->email) > self::EMAIL_MAX) {
            $erreurs[] = 'email';
        }
        if (strlen((string)$motDePasseClair) < self::MOT_DE_PASSE_MIN) {
            $erreurs[] = 'password';
        }
        return $erreurs;
    }

    // remplace l'ancienne fonction isAdmin()
    public function estAdmin()
    {
        return $this->roleId === self::ROLE_ADMIN;
    }

    // on ne garde que le hash (password_hash ajoute un "sel" différent à chaque fois)
    public function setMotDePasse($motDePasseClair)
    {
        $this->motDePasse = password_hash($motDePasseClair, PASSWORD_DEFAULT);
    }

    // compare le mot de passe tapé avec le hash enregistré
    public function verifierMotDePasse($motDePasseClair)
    {
        return $this->motDePasse !== null && password_verify($motDePasseClair, $this->motDePasse);
    }

    // ===================================================================
    //  BASE DE DONNÉES
    // ===================================================================

    // READ : un utilisateur par son id, ou null
    public static function trouver($id)
    {
        $ligne = BDD::ligne("SELECT * FROM users WHERE id = :id", ['id' => $id]);
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    // READ : un utilisateur par son login (pour la connexion), ou null
    public static function trouverParLogin($login)
    {
        $ligne = BDD::ligne("SELECT * FROM users WHERE username = :login", ['login' => $login]);
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    // le login ou l'email est-il déjà utilisé ?
    public static function existe($login, $email)
    {
        $ligne = BDD::ligne("SELECT id FROM users WHERE username = :login OR email = :email",
                            ['login' => $login, 'email' => $email]);
        return $ligne !== null;
    }

    // CREATE : enregistre le nouvel utilisateur (rôle Utilisateur), renvoie son id
    public function ajouter()
    {
        BDD::requete("INSERT INTO users (username, email, password, role_id) VALUES (:login, :email, :password, :role_id)", [
            'login'    => $this->username,
            'email'    => $this->email,
            'password' => $this->motDePasse,
            'role_id'  => $this->roleId,
        ]);
        $this->id = BDD::dernierId();
        return $this->id;
    }

    // les personnes qui ont au moins une tâche (liste du filtre "Personne" de l'admin)
    // renvoie un tableau d'objets User
    public static function proprietaires()
    {
        $sql = "SELECT DISTINCT users.id, users.username, users.role_id
                FROM users
                JOIN tasks ON tasks.user_id = users.id
                ORDER BY users.username";
        $users = [];
        foreach (BDD::lignes($sql) as $ligne) {
            $users[] = self::depuisLigne($ligne);
        }
        return $users;
    }

    // ===================================================================
    //  SESSION : qui est connecté ?
    // ===================================================================

    // connecte cet utilisateur : on range son id, son login et son rôle dans la session
    public function connecter()
    {
        session_regenerate_id(true);        // nouvel identifiant de session (protection contre la fixation de session)
        $_SESSION['id'] = $this->id;
        $_SESSION['username'] = $this->username;
        $_SESSION['role_id'] = $this->roleId;
    }

    // l'utilisateur connecté (objet User), ou null si personne n'est connecté
    // construit à partir de la session : pas besoin de requête SQL à chaque page
    public static function connecte()
    {
        if (!isset($_SESSION['id'])) {
            return null;
        }
        $u = new User($_SESSION['username'] ?? '');
        $u->id = (int)$_SESSION['id'];
        $u->roleId = (int)($_SESSION['role_id'] ?? self::ROLE_UTILISATEUR);
        return $u;
    }

    // pour les pages réservées aux membres : renvoie l'utilisateur connecté,
    // ou renvoie vers la page de connexion
    public static function exigerConnexion()
    {
        $utilisateur = self::connecte();
        if (!$utilisateur) {
            header("Location: ./login.php"); exit();
        }
        return $utilisateur;
    }

    // vide et supprime la session
    public static function deconnecter()
    {
        $_SESSION = [];
        session_destroy();
    }

    // ===================================================================
    //  GETTERS
    // ===================================================================
    public function getId()        { return $this->id; }
    public function getUsername()  { return $this->username; }
    public function getEmail()     { return $this->email; }
    public function getRoleId()    { return $this->roleId; }
    public function getCreatedAt() { return $this->createdAt; }
}
?>
