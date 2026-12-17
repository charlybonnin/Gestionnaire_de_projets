<?php
/**
 * Objet Commentaire
 * ------------------
 * Reprend tout ce qui était dans include/comments.php, rangé dans une classe :
 *   - les DONNÉES d'un commentaire (attributs privés + getters)
 *   - les RÈGLES (contenu obligatoire, réponses sur un seul niveau, droits de l'auteur et de l'admin)
 *   - les REQUÊTES SQL (ajouter, trouver, lister ceux d'une tâche, modifier, supprimer) via l'objet BDD
 *
 * Un commentaire appartient à une tâche (taskId) et à un auteur (userId).
 * Une RÉPONSE est un commentaire qui a un parent (parentId) : le commentaire principal auquel elle répond.
 */
class Commentaire
{
    // ===================================================================
    //  ATTRIBUTS : une colonne de la table comments = un attribut
    // ===================================================================
    private $id = null;
    private $taskId = null;
    private $userId = null;
    private $parentId = null;       // null = commentaire principal, sinon id du commentaire principal
    private $content = '';
    private $createdAt = null;
    private $updatedAt = null;

    // infos pour l'affichage
    private $username = null;       // nom de l'auteur (jointure sur users)
    private $reponses = [];         // pour un commentaire principal : ses réponses (objets Commentaire)

    // nouveau commentaire (pas encore en base)
    public function __construct($taskId = null, $userId = null, $content = '')
    {
        $this->taskId = $taskId !== null ? (int)$taskId : null;
        $this->userId = $userId !== null ? (int)$userId : null;
        $this->setContent($content);
    }

    // construit un objet Commentaire à partir d'une ligne SQL
    public static function depuisLigne($ligne)
    {
        $c = new Commentaire($ligne['task_id'], $ligne['user_id'], $ligne['content']);
        $c->id = (int)$ligne['id'];
        $c->parentId = $ligne['parent_id'] !== null ? (int)$ligne['parent_id'] : null;
        $c->createdAt = $ligne['created_at'];
        $c->updatedAt = $ligne['updated_at'];
        $c->username = $ligne['username'] ?? null;
        return $c;
    }

    // ===================================================================
    //  RÈGLES
    // ===================================================================

    // renvoie la liste des erreurs (vide = tout est bon)
    public function valider()
    {
        $erreurs = [];
        if ($this->content === '') {
            $erreurs[] = 'Le commentaire ne peut pas être vide';
        }
        return $erreurs;
    }

    /**
     * Fait de ce commentaire une réponse à $parent.
     * - le parent doit être sur la même tâche, sinon on refuse (renvoie false)
     * - une réponse à une réponse est rattachée au commentaire principal : un seul niveau de réponses
     */
    public function repondreA($parent)
    {
        if (!$parent || $parent->getTaskId() !== $this->taskId) {
            return false;
        }
        $this->parentId = $parent->getParentId() ?? $parent->getId();
        return true;
    }

    public function estReponse()
    {
        return $this->parentId !== null;
    }

    // a-t-il été modifié après sa création ?
    public function estModifie()
    {
        return $this->updatedAt != $this->createdAt;
    }

    // seul l'auteur peut modifier son commentaire
    public function peutModifier($utilisateur)
    {
        return $this->userId === $utilisateur->getId();
    }

    // l'auteur ou un admin peut le supprimer
    public function peutSupprimer($utilisateur)
    {
        return $this->peutModifier($utilisateur) || $utilisateur->estAdmin();
    }

    // ===================================================================
    //  BASE DE DONNÉES
    // ===================================================================

    // CREATE : enregistre le commentaire (ou la réponse), renvoie son id
    public function ajouter()
    {
        BDD::requete("INSERT INTO comments (task_id, user_id, parent_id, content) VALUES (:task_id, :user_id, :parent_id, :content)", [
            'task_id'   => $this->taskId,
            'user_id'   => $this->userId,
            'parent_id' => $this->parentId,
            'content'   => $this->content,
        ]);
        $this->id = BDD::dernierId();
        return $this->id;
    }

    // UPDATE : on vérifie aussi l'auteur dans la requête (seul l'auteur peut modifier)
    public function modifier($utilisateur)
    {
        BDD::requete("UPDATE comments SET content = :content WHERE id = :id AND user_id = :user_id", [
            'content' => $this->content,
            'id'      => $this->id,
            'user_id' => $utilisateur->getId(),
        ]);
    }

    // DELETE : les réponses sont supprimées avec lui (ON DELETE CASCADE dans la base)
    // les droits (auteur ou admin) sont vérifiés avant, avec peutSupprimer()
    public function supprimer()
    {
        BDD::requete("DELETE FROM comments WHERE id = :id", ['id' => $this->id]);
    }

    // READ : un commentaire, ou null
    public static function trouver($id)
    {
        if (!is_scalar($id) || !ctype_digit((string)$id)) {
            return null;
        }
        $ligne = BDD::ligne("SELECT comments.*, users.username
                             FROM comments
                             JOIN users ON users.id = comments.user_id
                             WHERE comments.id = :id", ['id' => (int)$id]);
        return $ligne ? self::depuisLigne($ligne) : null;
    }

    /**
     * READ : les commentaires d'une tâche, du plus ancien au plus récent.
     * Renvoie seulement les commentaires PRINCIPAUX ; leurs réponses sont rangées dedans (getReponses()).
     * (remplace selectCommentsByTask() + groupCommentsWithReplies())
     */
    public static function parTache($taskId)
    {
        $sql = "SELECT comments.*, users.username
                FROM comments
                JOIN users ON users.id = comments.user_id
                WHERE comments.task_id = :task_id
                ORDER BY comments.created_at ASC, comments.id ASC";
        $tous = [];
        foreach (BDD::lignes($sql, ['task_id' => $taskId]) as $ligne) {
            $tous[] = self::depuisLigne($ligne);
        }

        // 1er passage : les commentaires principaux, rangés par id
        $principaux = [];
        foreach ($tous as $c) {
            if (!$c->estReponse()) {
                $principaux[$c->getId()] = $c;
            }
        }
        // 2e passage : chaque réponse va dans son commentaire principal
        foreach ($tous as $c) {
            if ($c->estReponse() && isset($principaux[$c->getParentId()])) {
                $principaux[$c->getParentId()]->reponses[] = $c;
            }
        }
        return $principaux;
    }

    // ===================================================================
    //  GETTERS / SETTERS
    // ===================================================================
    public function getId()        { return $this->id; }
    public function getTaskId()    { return $this->taskId; }
    public function getUserId()    { return $this->userId; }
    public function getParentId()  { return $this->parentId; }
    public function getContent()   { return $this->content; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getUpdatedAt() { return $this->updatedAt; }
    public function getUsername()  { return $this->username; }
    public function getReponses()  { return $this->reponses; }

    // espaces au début et à la fin retirés (un commentaire avec seulement des espaces est vide)
    public function setContent($content)
    {
        $this->content = is_string($content) ? trim($content) : '';
    }
}
?>
