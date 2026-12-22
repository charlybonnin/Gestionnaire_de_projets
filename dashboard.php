<?php
$titrePage = 'Tableau de bord';
include('header.php');

// si l'utilisateur est pas connecté on le renvoie sur le login (objet User)
$utilisateur = User::exigerConnexion();

// les projets dont il est membre, avec leur avancement (classes/TableauDeBord.php)
$projets = (new TableauDeBord($utilisateur))->projets();

// htmlspecialchars : le login vient de l'utilisateur, on l'échappe pour éviter une faille XSS
echo '<p>Connecté en tant que '.htmlspecialchars($utilisateur->getUsername()).' <a href="./logout.php">Se déconnecter</a></p>';
?>

<main class="dashboard">
    <div class="dashboard-head">
        <h1>Mes projets</h1>
        <a href="./index.php" class="see-all">Voir tous les projets <span aria-hidden="true">→</span></a>
    </div>

    <?php if (count($projets) == 0) { ?>
        <p class="dashboard-empty">Vous n'êtes membre d'aucun projet pour le moment.</p>
    <?php } else { ?>
        <ul class="project-cards">
            <?php foreach ($projets as $p) { ?>
                <li class="project-card">
                    <h2><a href="./index.php?projet=<?= $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></a></h2>
                    <p class="project-progress-text">
                        <span><?= $p['terminees'] ?> / <?= $p['total'] ?> tâche<?= $p['total'] > 1 ? 's' : '' ?> terminée<?= $p['terminees'] > 1 ? 's' : '' ?></span>
                        <strong><?= $p['pourcent'] ?> %</strong>
                    </p>
                    <!-- barre remplie selon la part de tâches terminées -->
                    <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $p['pourcent'] ?>"
                         aria-label="Avancement de <?= htmlspecialchars($p['nom']) ?>">
                        <span class="progress-bar" style="width: <?= $p['pourcent'] ?>%"></span>
                    </div>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</main>

<?php
include('footer.php');
?>
