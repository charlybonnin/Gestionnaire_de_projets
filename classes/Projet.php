<?php
/**
 * Objet Projet
 * -------------
 * Un projet regroupe plusieurs tâches (table projects, lien par tasks.project_id).
 * Même organisation que la classe Tache :
 *   - les DONNÉES d'un projet (attributs privés + getters / setters)
 *   - les RÈGLES (validation du nom)
 *   - les REQUÊTES SQL (lister, trouver, ajouter)
 *
 * Comme pour Tache, les méthodes qui parlent à la base reçoivent $pdo en paramètre
 * (il sera remplacé par l'objet BDD quand on le créera).
 */
class Projet
{
    const NOM_MAX = 100;            // taille de la colonne name en base

    // ===================================================================
    //  ATTRIBUTS : une colonne de la table projects = un attribut
    // ===================================================================
    private $id = null;
    private $name = '';
    private $description = '';
    private $createdAt = null;

    // nouveau projet (pas encore en base)
    public function __construct($name = '', $description = '')
    {
        $this->setName($name);
        $this->setDescription($description);
    }

    // construit un objet Projet à partir d'une ligne SQL
    public static function depuisLigne($ligne)
    {
        $p = new Projet($ligne['name'], $ligne['description'] ?? '');
        $p->id = (int)$ligne['id'];
        $p->createdAt = $ligne['created_at'] ?? null;
        return $p;
    }

    // ===================================================================
    //  RÈGLES
    // ===================================================================

    // renvoie la liste des erreurs (vide = tout est bon)
    public function valider()
    {
        $erreurs = [];
        if ($this->name === '') {
            $erreurs[] = 'Le nom du projet est obligatoire';
        } elseif (mb_strlen($this->name) > self::NOM_MAX) {
            $erreurs[] = 'Le nom du projet doit faire '.self::NOM_MAX.' caractères maximum';
        }
        return $erreurs;
    }

    // ===================================================================
    //  BASE DE DONNÉES
    // ===================================================================

    // READ : tous les projets, par ordre alphabétique (liste déroulante)
    public static function tous($pdo)
    {
        $projets = [];
        foreach ($pdo->query("SELECT * FROM projects ORDER BY name")->fetchAll() as $ligne) {
            $projets[] = self::depuisLigne($ligne);
        }
        return $projets;
    }

    // READ : un projet, ou null s'il n'existe pas
    // (sert aussi à vérifier qu'un id envoyé par un formulaire ou l'URL est un vrai projet)
    public static function trouver($pdo, $id)
    {
        if (!ctype_digit((string)$id)) {
            return null;                                // "abc", "", tableau... -> pas de projet
        }
        $req = $pdo->prepare("SELECT * FROM projects WHERE id = :id");
        $req->execute(['id' => (int)$id]);
        $ligne = $req->fetch();
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    // CREATE : enregistre un nouveau projet, renvoie son id
    // (pas encore de page pour créer un projet : prévu pour la suite)
    public function ajouter($pdo)
    {
        $req = $pdo->prepare("INSERT INTO projects (name, description) VALUES (:name, :description)");
        $req->execute(['name' => $this->name, 'description' => $this->description]);
        $this->id = (int)$pdo->lastInsertId();
        return $this->id;
    }

    // ===================================================================
    //  GETTERS / SETTERS
    // ===================================================================
    public function getId()          { return $this->id; }
    public function getName()        { return $this->name; }
    public function getDescription() { return $this->description; }
    public function getCreatedAt()   { return $this->createdAt; }

    public function setName($name)               { $this->name = trim((string)$name); }
    public function setDescription($description) { $this->description = (string)$description; }
}
?>
