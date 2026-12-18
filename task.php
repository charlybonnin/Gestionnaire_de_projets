<?php
require_once('./include/init.php');
include_once('./include/tasks.php');

// si l'utilisateur est pas connecté on le renvoie sur le login
// (avant tout affichage, sinon les redirections ci-dessous ne peuvent plus se faire)
$utilisateur = User::exigerConnexion();

if (!isset($_GET['id'])) {
    header("Location: ./index.php"); exit();
}

$task = Tache::trouver($_GET['id'], $utilisateur);   // objet Tache : la sienne, ou n'importe laquelle pour l'admin

// la tache existe pas ou appartient à quelqu'un d'autre
if (!$task) {
    header("Location: ./index.php"); exit();
}

$projets = Projet::tous();      // [Projet] pour la liste déroulante du formulaire de modification

// commentaires principaux (objets Commentaire), avec leurs réponses rangées dedans
$threads = Commentaire::parTache($task->getId());
$nbReponses = 0;
foreach ($threads as $comment) {
    $nbReponses += count($comment->getReponses());
}

$statuts = getStatuts();
$priorites = Tache::PRIORITES;

// seul le propriétaire peut modifier / supprimer la tache (l'admin peut juste la voir)
$isOwner = $task->estProprietaire($utilisateur);

// on affiche le formulaire seulement si on a cliqué sur "Modifier"
$modeModif = isset($_GET['modifier']) && $isOwner;

// id du commentaire qu'on est en train de modifier (s'il y en a un)
$editCommentId = $_GET['editComment'] ?? null;

// id du commentaire auquel on est en train de répondre (s'il y en a un)
$replyToId = $_GET['reply'] ?? null;

// [Projet] retour sur la liste du projet de la tâche (aussi après une suppression)
$paramsRetour = $task->getProjectId() ? ['projet' => $task->getProjectId()] : [];

$titrePage = 'Tâche : '.$task->getTitle();     // échappé dans header.php
$pageActive = '';                               // menu affiché, aucune entrée active
include('header.php');
?>

<p><a href="<?= htmlspecialchars(urlTaches($paramsRetour)) ?>">← Retour aux tâches</a></p>

<div class="task-page">

    <!-- colonne de gauche : infos de la tache -->
    <aside class="task-infos">
        <table>
            <caption class="sr-only">Informations sur la tâche</caption>
            <tr><th scope="row">Projet</th><td><?= $task->getProjectName() !== null ? htmlspecialchars($task->getProjectName()) : 'Aucun projet' ?></td></tr>
            <tr><th scope="row">Propriétaire</th><td><?= htmlspecialchars($task->getUsername()) ?></td></tr>
            <tr><th scope="row">Statut</th><td><?= badgeStatut($task->getStatus()) ?></td></tr>
            <tr><th scope="row">Priorité</th><td><?= badgePriorite($task->getPriority()) ?></td></tr>
            <!-- [E6] date de début : remplie automatiquement au passage "En cours" -->
            <tr><th scope="row">Commencée le</th><td><?= $task->getStartDate() ? date('d/m/Y H:i', strtotime($task->getStartDate())) : 'Pas encore commencée' ?></td></tr>
            <tr<?= $task->estEnRetard() ? ' class="is-late"' : '' ?>><th scope="row">Échéance</th>
                <td><?= dateCourte($task->getDueDate()) ?><?= $task->estEnRetard() ? ' <span class="badge badge-late">En retard</span>' : '' ?></td></tr>
            <tr><th scope="row">Créée le</th><td><?= dateCourte($task->getCreatedAt(), 'd/m/Y H:i') ?></td></tr>
            <tr><th scope="row">Modifiée le</th><td><?= dateCourte($task->getUpdatedAt(), 'd/m/Y H:i') ?></td></tr>
        </table>
        <?php if ($isOwner) { ?>
            <!-- formulaire POST + jeton (protection CSRF) ; confirmation dans une boîte de dialogue (include/dialogSuppression.php) -->
            <form action="deleteTask.php" method="post" class="js-delete-form task-delete" data-titre="<?= htmlspecialchars($task->getTitle()) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= $task->getId() ?>" />
                <input type="hidden" name="retour" value="<?= htmlspecialchars(http_build_query($paramsRetour)) ?>" />
                <button type="submit" class="danger">Supprimer la tâche</button>
            </form>
        <?php } ?>
    </aside>

    <!-- colonne du milieu : récap de la tache puis commentaires -->
    <main class="task-main">

        <section class="task-recap">
            <?php if (isset($_GET['modifie'])) { echo '<div class="alert alert-ok" role="status">Tâche modifiée</div>'; } ?>
            <?php if (isset($_GET['cree'])) { echo '<div class="alert alert-ok" role="status">Tâche créée</div>'; } ?>

            <?php if (!$modeModif) { ?>
                <!-- lecture seule -->
                <h1><?= htmlspecialchars($task->getTitle()) ?></h1>
                <p><?= nl2br(htmlspecialchars($task->getDescription())) ?></p>
                <?php if ($isOwner) { ?>
                    <a href="./task.php?id=<?= $task->getId() ?>&modifier=1">Modifier</a>
                <?php } ?>

            <?php } else { ?>
                <!-- formulaire de modification -->
                <form action="updateTask.php" method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= $task->getId() ?>" />
                    <div class="form">
                        <label for="project_id">projet</label>
                        <select name="project_id" id="project_id">
                            <option value="">Aucun projet</option>
                            <?php foreach ($projets as $projet) { ?>
                                <option value="<?= $projet->getId() ?>" <?= $task->getProjectId() === $projet->getId() ? 'selected' : '' ?>><?= htmlspecialchars($projet->getName()) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form">
                        <label for="title">titre</label>
                        <input type="text" name="title" id="title" maxlength="150" required value="<?= htmlspecialchars($task->getTitle()) ?>" />
                    </div>
                    <div class="form">
                        <label for="description">description</label>
                        <textarea name="description" id="description"><?= htmlspecialchars($task->getDescription()) ?></textarea>
                    </div>
                    <div class="form">
                        <label for="status">statut</label>
                        <select name="status" id="status">
                            <?php foreach ($statuts as $valeur => $texte) { ?>
                                <option value="<?= $valeur ?>" <?= $task->getStatus() == $valeur ? 'selected' : '' ?>><?= $texte ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form">
                        <label for="priority">priorité</label>
                        <select name="priority" id="priority">
                            <?php foreach ($priorites as $valeur => $texte) { ?>
                                <option value="<?= $valeur ?>" <?= $task->getPriority() == $valeur ? 'selected' : '' ?>><?= $texte ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form">
                        <label for="due_date">échéance</label>
                        <input type="date" name="due_date" id="due_date" value="<?= $task->getDueDate() ?>" />
                    </div>
                    <input type="submit" value="Enregistrer" />
                    <a href="./task.php?id=<?= $task->getId() ?>">Annuler</a>
                </form>
            <?php } ?>
        </section>

        <section class="task-comments">
            <h2>Commentaires (<?= count($threads) ?>)
                <?php if ($nbReponses > 0) { ?><small>· <?= $nbReponses ?> réponse<?= $nbReponses > 1 ? 's' : '' ?></small><?php } ?>
            </h2>

            <?php if (count($threads) == 0) { echo '<p>Aucun commentaire pour le moment.</p>'; } ?>

            <?php foreach ($threads as $comment) { ?>
                <div class="comment-thread">
                    <?php
                        // le commentaire principal
                        $c = $comment; $auteurParent = null;
                        include('./include/commentItem.php');
                    ?>

                    <?php if (count($comment->getReponses()) > 0 || $replyToId == $comment->getId()) { ?>
                        <div class="comment-replies">
                            <?php foreach ($comment->getReponses() as $reply) {
                                // les réponses, en retrait sous le commentaire
                                $c = $reply; $auteurParent = $comment->getUsername();
                                include('./include/commentItem.php');
                            } ?>

                            <?php if ($replyToId == $comment->getId()) { ?>
                                <!-- formulaire de réponse (différent de l'ajout d'un commentaire) -->
                                <form action="sendComment.php" method="post" class="reply-form" id="reply-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="task_id" value="<?= $task->getId() ?>" />
                                    <input type="hidden" name="parent_id" value="<?= $comment->getId() ?>" />
                                    <div class="form">
                                        <label for="reply-content">Répondre à <?= htmlspecialchars($comment->getUsername()) ?></label>
                                        <textarea name="content" id="reply-content" required autofocus></textarea>
                                    </div>
                                    <input type="submit" value="Répondre" />
                                    <a href="./task.php?id=<?= $task->getId() ?>#comment-<?= $comment->getId() ?>">Annuler</a>
                                </form>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>

            <!-- ajouter un commentaire -->
            <form action="sendComment.php" method="post">
                <?= csrfField() ?>
                <input type="hidden" name="task_id" value="<?= $task->getId() ?>" />
                <div class="form">
                    <label for="content">Ajouter un commentaire</label>
                    <textarea name="content" id="content" required></textarea>
                </div>
                <input type="submit" value="Envoyer" />
            </form>
        </section>

    </main>
</div>

<?php
include('./include/dialogSuppression.php');
include('footer.php');
?>
