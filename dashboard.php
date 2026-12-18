<?php
require_once('./include/init.php');
require_once('./include/stats.php');

// page réservée aux personnes connectées (sinon : login.php)
$utilisateur = User::exigerConnexion();

// ===== calculs (tous dans include/stats.php) =====
$synthese    = statsSynthese($utilisateur);
$parStatut   = statsParStatut($utilisateur);
$parPriorite = statsParPriorite($utilisateur);
$parProjet   = statsParProjet($utilisateur);
$prochaines  = statsProchainesEcheances($utilisateur);
$modifiees   = statsDernieresModifiees($utilisateur);

$avancement = pourcentage($synthese['terminees'], $synthese['taches']);
$maxStatut   = max(1, max($parStatut));      // la plus grande barre fait 100 %
$maxPriorite = max(1, max($parPriorite));

// cartes de synthèse : [chiffre, texte, lien vers la liste filtrée, classe de couleur]
$cartes = [
    [$synthese['projets'],      'Projets',                urlTaches(),                              ''],
    [$synthese['taches'],       'Tâches',                 urlTaches(),                              ''],
    [$synthese['commentaires'], 'Commentaires',           urlTaches(['commentaires' => 1]),         ''],
    [$synthese['terminees'],    'Terminées',              urlTaches(['status' => 'done']),          'card-done'],
    [$synthese['en_cours'],     'En cours',               urlTaches(['status' => 'doing']),         'card-doing'],
    [$synthese['en_retard'],    'En retard',              urlTaches(['echeance' => 'retard', 'sort' => 'echeance']),  'card-late'],
    [$synthese['semaine'],      'Échéance sous 7 jours',  urlTaches(['echeance' => 'semaine', 'sort' => 'echeance']), 'card-soon'],
];

$titrePage = 'Tableau de bord';
$pageActive = 'dashboard';
include('header.php');
?>

<main class="dashboard">
    <h1>Tableau de bord</h1>

    <?php if ($synthese['taches'] == 0) { ?>
        <!-- état vide : aucune tâche -->
        <section class="empty-state">
            <p>Vous n'avez encore aucune tâche<?= $synthese['projets'] == 0 ? ' et aucun projet n\'existe' : '' ?>.</p>
            <a href="./addTask.php" class="add-button">Ajouter une tâche</a>
        </section>
    <?php } ?>

    <!-- 1. cartes de synthèse : chaque carte ouvre la liste avec le filtre correspondant -->
    <section aria-labelledby="titre-synthese">
        <h2 id="titre-synthese" class="sr-only">Synthèse</h2>
        <ul class="stat-cards">
            <?php foreach ($cartes as [$nombre, $texte, $lien, $classe]) { ?>
                <li>
                    <a class="stat-card <?= $classe ?>" href="<?= htmlspecialchars($lien) ?>">
                        <span class="stat-number"><?= $nombre ?></span>
                        <span class="stat-label"><?= $texte ?></span>
                    </a>
                </li>
            <?php } ?>
        </ul>
    </section>

    <?php if ($synthese['taches'] > 0) { ?>
    <div class="dashboard-grid">

        <!-- avancement global -->
        <section class="dashboard-panel" aria-labelledby="titre-avancement">
            <h2 id="titre-avancement">Avancement global</h2>
            <p class="big-percent"><?= $avancement ?> %</p>
            <div class="progress" role="img" aria-label="<?= $avancement ?> % des tâches terminées">
                <span class="progress-bar" style="width: <?= $avancement ?>%"></span>
            </div>
            <p class="muted">
                <a href="<?= htmlspecialchars(urlTaches(['status' => 'done'])) ?>"><?= $synthese['terminees'] ?> terminée<?= $synthese['terminees'] > 1 ? 's' : '' ?></a>
                sur <a href="<?= htmlspecialchars(urlTaches()) ?>"><?= $synthese['taches'] ?> tâche<?= $synthese['taches'] > 1 ? 's' : '' ?></a>
            </p>
        </section>

        <!-- 2a. répartition par statut (barres CSS, le nombre est toujours écrit) -->
        <section class="dashboard-panel" aria-labelledby="titre-statuts">
            <h2 id="titre-statuts">Par statut</h2>
            <ul class="bar-list">
                <?php foreach ($parStatut as $statut => $nb) { ?>
                    <li>
                        <a href="<?= htmlspecialchars(urlTaches(['status' => $statut])) ?>" class="bar-row">
                            <span class="bar-label"><?= badgeStatut($statut) ?></span>
                            <span class="bar-track" aria-hidden="true"><span class="bar bar-status-<?= $statut ?>" style="width: <?= pourcentage($nb, $maxStatut) ?>%"></span></span>
                            <span class="bar-value"><?= $nb ?></span>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </section>

        <!-- 2b. répartition par priorité -->
        <section class="dashboard-panel" aria-labelledby="titre-priorites">
            <h2 id="titre-priorites">Par priorité</h2>
            <ul class="bar-list">
                <?php foreach (array_reverse($parPriorite, true) as $prio => $nb) { ?>
                    <li>
                        <a href="<?= htmlspecialchars(urlTaches(['priority' => $prio])) ?>" class="bar-row">
                            <span class="bar-label"><?= badgePriorite($prio) ?></span>
                            <span class="bar-track" aria-hidden="true"><span class="bar bar-prio-<?= $prio ?>" style="width: <?= pourcentage($nb, $maxPriorite) ?>%"></span></span>
                            <span class="bar-value"><?= $nb ?></span>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </section>
    </div>
    <?php } ?>

    <!-- 3. avancement par projet -->
    <section class="dashboard-panel" aria-labelledby="titre-projets">
        <h2 id="titre-projets">Avancement par projet</h2>
        <?php if (count($parProjet) == 0) { ?>
            <p class="muted">Aucun projet pour le moment.</p>
        <?php } else { ?>
            <div class="table-scroll">
                <table class="dashboard-table">
                    <caption class="sr-only">Nombre de tâches par projet et par statut</caption>
                    <thead>
                        <tr>
                            <th scope="col">Projet</th>
                            <th scope="col">Tâches</th>
                            <?php foreach (Tache::STATUTS as $texte) { ?><th scope="col"><?= $texte ?></th><?php } ?>
                            <th scope="col">Avancement</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($parProjet as $p) { ?>
                            <tr<?= $p['id'] === 'aucun' ? ' class="row-no-project"' : '' ?>>
                                <th scope="row"><a href="<?= htmlspecialchars(urlTaches(['projet' => $p['id']])) ?>"><?= htmlspecialchars($p['nom']) ?></a></th>
                                <td><?= $p['total'] ?></td>
                                <?php foreach ($p['statuts'] as $statut => $nb) { ?>
                                    <td>
                                        <?php if ($nb > 0) { ?>
                                            <a href="<?= htmlspecialchars(urlTaches(['projet' => $p['id'], 'status' => $statut])) ?>" aria-label="<?= $nb ?> <?= Tache::STATUTS[$statut] ?> dans <?= htmlspecialchars($p['nom']) ?>"><?= $nb ?></a>
                                        <?php } else { ?>
                                            <span class="muted">0</span>
                                        <?php } ?>
                                    </td>
                                <?php } ?>
                                <td class="cell-progress">
                                    <div class="progress progress-small" aria-hidden="true"><span class="progress-bar" style="width: <?= $p['pourcent'] ?>%"></span></div>
                                    <span><?= $p['pourcent'] ?> %</span>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row">Total</th>
                            <td><?= $synthese['taches'] ?></td>
                            <?php foreach ($parStatut as $nb) { ?><td><?= $nb ?></td><?php } ?>
                            <td><?= $avancement ?> %</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php } ?>
    </section>

    <?php if ($synthese['taches'] > 0) { ?>
    <div class="dashboard-grid dashboard-grid-2">
        <!-- 4a. prochaines échéances -->
        <section class="dashboard-panel" aria-labelledby="titre-echeances">
            <h2 id="titre-echeances">Prochaines échéances</h2>
            <?php if (count($prochaines) == 0) { ?>
                <p class="muted">Aucune échéance à venir pour les tâches en cours.</p>
            <?php } else { ?>
                <table class="dashboard-table">
                    <caption class="sr-only">Les <?= count($prochaines) ?> prochaines échéances</caption>
                    <thead><tr><th scope="col">Tâche</th><th scope="col">Statut</th><th scope="col">Échéance</th></tr></thead>
                    <tbody>
                        <?php foreach ($prochaines as $t) { ?>
                            <tr>
                                <td><a href="./task.php?id=<?= $t->getId() ?>"><?= htmlspecialchars($t->getTitle()) ?></a></td>
                                <td><?= badgeStatut($t->getStatus()) ?></td>
                                <td class="nowrap"><?= dateCourte($t->getDueDate()) ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <p><a href="<?= htmlspecialchars(urlTaches(['echeance' => 'semaine', 'sort' => 'echeance'])) ?>">Voir les échéances des 7 prochains jours</a></p>
            <?php } ?>
        </section>

        <!-- 4b. dernières tâches modifiées -->
        <section class="dashboard-panel" aria-labelledby="titre-modifiees">
            <h2 id="titre-modifiees">Dernières modifications</h2>
            <table class="dashboard-table">
                <caption class="sr-only">Les <?= count($modifiees) ?> dernières tâches modifiées</caption>
                <thead><tr><th scope="col">Tâche</th><th scope="col">Statut</th><th scope="col">Modifiée le</th></tr></thead>
                <tbody>
                    <?php foreach ($modifiees as $t) { ?>
                        <tr>
                            <td><a href="./task.php?id=<?= $t->getId() ?>"><?= htmlspecialchars($t->getTitle()) ?></a></td>
                            <td><?= badgeStatut($t->getStatus()) ?></td>
                            <td class="nowrap"><?= dateCourte($t->getUpdatedAt(), 'd/m/Y H:i') ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </section>
    </div>
    <?php } ?>

    <p class="dashboard-footer"><a href="./index.php" class="add-button add-button-secondary">Voir toutes les tâches</a></p>
</main>

<?php
include('footer.php');
?>
