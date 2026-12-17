<?php
    // affiche UN commentaire ou UNE réponse
    // variables attendues : $c (objet Commentaire), $task, $utilisateur (objet User connecté), $editCommentId,
    //                       $auteurParent (nom de l'auteur du commentaire d'origine, pour une réponse)
?>
<div class="<?= $c->estReponse() ? 'comment comment-reply' : 'comment' ?>" id="comment-<?= $c->getId() ?>">
    <p class="comment-header">
        <?php if ($c->estReponse()) { ?>
            <span class="badge badge-reply">↳ Réponse</span>
        <?php } else { ?>
            <span class="badge badge-comment">Commentaire</span>
        <?php } ?>
        <strong><?= htmlspecialchars($c->getUsername()) ?></strong>
        <?php if ($c->estReponse()) { ?>
            a répondu à <strong><?= htmlspecialchars($auteurParent) ?></strong>
        <?php } ?>
        le <?= date('d/m/Y à H:i', strtotime($c->getCreatedAt())) ?>
        <?= $c->estModifie() ? '(modifié)' : '' ?>
    </p>

    <?php if ($editCommentId == $c->getId() && $c->peutModifier($utilisateur)) { ?>
        <!-- formulaire de modification -->
        <form action="updateComment.php" method="post">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $c->getId() ?>" />
            <div class="form">
                <textarea name="content" required><?= htmlspecialchars($c->getContent()) ?></textarea>
            </div>
            <input type="submit" value="Enregistrer" />
            <a href="./task.php?id=<?= $task->getId() ?>#comment-<?= $c->getId() ?>">Annuler</a>
        </form>
    <?php } else { ?>
        <p><?= nl2br(htmlspecialchars($c->getContent())) ?></p>
        <p class="comment-actions">
            <!-- répondre : une réponse à une réponse va dans la même discussion -->
            <a href="./task.php?id=<?= $task->getId() ?>&reply=<?= $c->getParentId() ?? $c->getId() ?>#reply-form">Répondre</a>
            <?php if ($c->peutModifier($utilisateur)) { ?>
                <a href="./task.php?id=<?= $task->getId() ?>&editComment=<?= $c->getId() ?>#comment-<?= $c->getId() ?>">Modifier</a>
            <?php } ?>
            <?php if ($c->peutSupprimer($utilisateur)) { ?>
                <form action="deleteComment.php" method="post" class="inline-form" onsubmit="return confirm('<?= $c->estReponse() ? 'Supprimer cette réponse ?' : 'Supprimer ce commentaire et ses réponses ?' ?>')">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= $c->getId() ?>" />
                    <button type="submit" class="link-button">Supprimer</button>
                </form>
            <?php } ?>
        </p>
    <?php } ?>
</div>
