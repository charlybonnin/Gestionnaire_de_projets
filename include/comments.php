<?php
    // à inclure APRES include/tasks.php (qui charge déjà bdd.php et les objets)
    // les requêtes passent par l'objet BDD ; $utilisateur est l'objet User connecté

    function selectCommentsByTask($task_id){
        // on récupère aussi le nom de l'auteur avec une jointure sur users
        $sql = "SELECT comments.*, users.username
                FROM comments
                JOIN users ON users.id = comments.user_id
                WHERE comments.task_id = :task_id
                ORDER BY comments.created_at ASC";
        return BDD::lignes($sql, ['task_id' => $task_id]);
    }
    function selectCommentById($id){
        return BDD::ligne("SELECT * FROM comments WHERE id = :id", ['id' => $id]);   // un seul commentaire (ou null)
    }
    function addComment($task_id, $user_id, $content, $parent_id = null){
        // $parent_id = null -> commentaire normal, sinon -> réponse au commentaire $parent_id
        $sql = "INSERT INTO comments (task_id, user_id, parent_id, content) VALUES (:task_id, :user_id, :parent_id, :content)";
        BDD::requete($sql, ['task_id' => $task_id, 'user_id' => $user_id, 'parent_id' => $parent_id, 'content' => $content]);
    }

    // range les commentaires : les commentaires principaux, avec leurs réponses dans ['replies']
    function groupCommentsWithReplies($comments){
        $principaux = [];
        foreach ($comments as $comment) {
            if ($comment['parent_id'] === null) {
                $comment['replies'] = [];
                $principaux[$comment['id']] = $comment;
            }
        }
        foreach ($comments as $comment) {
            if ($comment['parent_id'] !== null && isset($principaux[$comment['parent_id']])) {
                $principaux[$comment['parent_id']]['replies'][] = $comment;
            }
        }
        return $principaux;
    }
    function updateComment($id, $user_id, $content){
        // seulement l'auteur du commentaire peut le modifier
        $sql = "UPDATE comments SET content = :content WHERE id = :id AND user_id = :user_id";
        BDD::requete($sql, ['content' => $content, 'id' => $id, 'user_id' => $user_id]);
    }
    function deleteComment($id){
        // la vérification auteur / admin est faite dans deleteComment.php
        BDD::requete("DELETE FROM comments WHERE id = :id", ['id' => $id]);
    }

    // droits sur un commentaire pour l'utilisateur connecté (objet User)
    function canEditComment($comment, $utilisateur){
        return $comment['user_id'] == $utilisateur->getId();
    }
    function canDeleteComment($comment, $utilisateur){
        return $comment['user_id'] == $utilisateur->getId() || $utilisateur->estAdmin();
    }
?>
