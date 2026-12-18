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

$total = $synthese['taches'];
$avancement = pourcentage($synthese['terminees'], $total);

// couleur fixe de chaque statut et de chaque priorité (la même que leurs badges)
$couleursStatut   = ['new' => 'blue', 'doing' => 'teal', 'waiting' => 'orange', 'done' => 'green', 'abandoned' => 'grey'];
$couleursPriorite = [1 => 'grey', 2 => 'blue', 3 => 'red'];

$titrePage = 'Tableau de bord';
$pageActive = 'dashboard';
include('header.php');
?>

<main class="dashboard">
    <h1>Tableau de bord</h1>

    <!-- message lu par les lecteurs d'écran après une actualisation -->
    <p class="sr-only" id="dashboard-annonce" aria-live="polite"></p>

    <?php if ($total == 0) { ?>
        <!-- état vide : aucune tâche -->
        <section class="empty-state">
            <p>Vous n'avez encore aucune tâche<?= $synthese['projets'] == 0 ? ' et aucun projet n\'existe' : '' ?>.</p>
            <a href="./addTask.php" class="add-button">Ajouter une tâche</a>
        </section>
    <?php } ?>

    <!-- ===== 1. tâches à faire par projet : une jauge par projet ===== -->
    <!-- chiffre = tâches à faire (ni terminées ni abandonnées) ; anneau = part des tâches du projet qui restent à faire -->
    <section class="panel" id="panel-projets" aria-labelledby="panel-projets-titre">
        <?= enTetePanneau('panel-projets', 'Tâches à faire par projet') ?>
        <div class="panel-body">
            <?php if (count($parProjet) == 0) { ?>
                <p class="muted">Aucun projet pour le moment.</p>
            <?php } else { ?>
                <div class="gauge-grid">
                    <?php foreach ($parProjet as $p) {
                        $reste = pourcentage($p['ouvertes'], $p['total']);
                        echo jauge($p['ouvertes'], $reste, couleurNiveau($reste), $p['nom'],
                                   urlTaches(['projet' => $p['id'], 'ouvertes' => 1]),
                                   $p['total'] == 0 ? 'Aucune tâche' : 'à faire sur '.$p['total'].' tâche'.($p['total'] > 1 ? 's' : ''));
                    } ?>
                </div>
            <?php } ?>
        </div>
    </section>

    <!-- ===== 2. grands chiffres ===== -->
    <div class="panel-row">
        <section class="panel" id="panel-ensemble" aria-labelledby="panel-ensemble-titre">
            <?= enTetePanneau('panel-ensemble', 'Vue d\'ensemble') ?>
            <div class="panel-body big-stats">
                <?= grandChiffre($synthese['projets'], 'Projets', urlTaches()) ?>
                <?= grandChiffre($total, 'Tâches', urlTaches()) ?>
                <?= grandChiffre($synthese['commentaires'], 'Commentaires', urlTaches(['commentaires' => 1])) ?>
            </div>
        </section>

        <section class="panel" id="panel-nouvelles" aria-labelledby="panel-nouvelles-titre">
            <?= enTetePanneau('panel-nouvelles', 'Nouvelles tâches non commencées') ?>
            <div class="panel-body big-stats">
                <?= grandChiffre($synthese['nouvelles'], 'Toutes', urlTaches(['status' => 'new'])) ?>
                <?= grandChiffre($synthese['nouvelles_retard'], 'En retard', urlTaches(['status' => 'new', 'echeance' => 'retard', 'sort' => 'echeance']), true) ?>
            </div>
        </section>

        <section class="panel" id="panel-echeances" aria-labelledby="panel-echeances-titre">
            <?= enTetePanneau('panel-echeances', 'Échéances des tâches à faire') ?>
            <div class="panel-body big-stats">
                <?= grandChiffre($synthese['en_retard'], 'En retard', urlTaches(['echeance' => 'retard', 'sort' => 'echeance']), true) ?>
                <?= grandChiffre($synthese['semaine'], 'Sous 7 jours', urlTaches(['echeance' => 'semaine', 'sort' => 'echeance'])) ?>
            </div>
        </section>
    </div>

    <?php if ($total > 0) { ?>
    <!-- ===== 3. jauges par statut et par priorité, avancement global ===== -->
    <div class="panel-row panel-row-4">
        <section class="panel" id="panel-avancement" aria-labelledby="panel-avancement-titre">
            <?= enTetePanneau('panel-avancement', 'Avancement global') ?>
            <div class="panel-body">
                <?= jauge($avancement.' %', $avancement, 'green', 'Terminées', urlTaches(['status' => 'done']),
                          $synthese['terminees'].' sur '.$total.' tâche'.($total > 1 ? 's' : '')) ?>
            </div>
        </section>

        <section class="panel panel-wide" id="panel-statuts" aria-labelledby="panel-statuts-titre">
            <?= enTetePanneau('panel-statuts', 'Tâches par statut') ?>
            <div class="panel-body gauge-grid gauge-grid-small">
                <?php foreach ($parStatut as $statut => $nb) {
                    echo jauge($nb, pourcentage($nb, $total), $couleursStatut[$statut], Tache::STATUTS[$statut],
                               urlTaches(['status' => $statut]), pourcentage($nb, $total).' % des tâches');
                } ?>
            </div>
        </section>

        <section class="panel" id="panel-priorites" aria-labelledby="panel-priorites-titre">
            <?= enTetePanneau('panel-priorites', 'Tâches par priorité') ?>
            <div class="panel-body gauge-list">
                <?php foreach (array_reverse($parPriorite, true) as $prio => $nb) {
                    echo jauge($nb, pourcentage($nb, $total), $couleursPriorite[$prio], 'Priorité '.mb_strtolower(Tache::PRIORITES[$prio]),
                               urlTaches(['priority' => $prio]));
                } ?>
            </div>
        </section>
    </div>

    <!-- ===== 4. prochaines échéances et dernières modifications ===== -->
    <div class="panel-row panel-row-2">
        <section class="panel" id="panel-prochaines" aria-labelledby="panel-prochaines-titre">
            <?= enTetePanneau('panel-prochaines', 'Prochaines échéances') ?>
            <div class="panel-body">
                <?php if (count($prochaines) == 0) { ?>
                    <p class="muted">Aucune échéance à venir pour les tâches à faire.</p>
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
                <?php } ?>
            </div>
        </section>

        <section class="panel" id="panel-modifiees" aria-labelledby="panel-modifiees-titre">
            <?= enTetePanneau('panel-modifiees', 'Dernières modifications') ?>
            <div class="panel-body">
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
            </div>
        </section>
    </div>

    <!-- ===== 5. détail par projet : répartition par statut et barre de progression ===== -->
    <section class="panel" id="panel-detail" aria-labelledby="panel-detail-titre">
        <?= enTetePanneau('panel-detail', 'Détail par projet') ?>
        <div class="panel-body table-scroll">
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
                        <td><?= $total ?></td>
                        <?php foreach ($parStatut as $nb) { ?><td><?= $nb ?></td><?php } ?>
                        <td><?= $avancement ?> %</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
    <?php } ?>
</main>

<script>
    // ===== bouton « Actualiser » de chaque panneau =====
    // on recharge la page en arrière-plan et on remplace seulement le contenu du panneau (le reste ne bouge pas)
    document.querySelectorAll('[data-refresh]').forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            var id = bouton.getAttribute('data-refresh');
            var panneau = document.getElementById(id);
            var titre = panneau.querySelector('h2').textContent;
            if (bouton.classList.contains('is-loading')) { return; }   // déjà en cours
            bouton.classList.add('is-loading');
            bouton.setAttribute('aria-disabled', 'true');   // pas "disabled" : le focus clavier resterait perdu
            panneau.setAttribute('aria-busy', 'true');

            fetch(window.location.href, { cache: 'no-store', credentials: 'same-origin' })
                .then(function (reponse) { return reponse.text(); })
                .then(function (html) {
                    var page = new DOMParser().parseFromString(html, 'text/html');
                    var nouveau = page.querySelector('#' + id + ' .panel-body');
                    if (!nouveau) {                         // session expirée (page de connexion) ou panneau disparu
                        window.location.reload();
                        return;
                    }
                    panneau.querySelector('.panel-body').replaceWith(nouveau);
                    document.getElementById('dashboard-annonce').textContent =
                        '« ' + titre + ' » actualisé à ' + new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
                })
                .catch(function () {
                    document.getElementById('dashboard-annonce').textContent = 'Impossible d\'actualiser « ' + titre + ' ».';
                })
                .finally(function () {
                    bouton.classList.remove('is-loading');
                    bouton.removeAttribute('aria-disabled');
                    panneau.removeAttribute('aria-busy');
                });
        });
    });
</script>

<?php
include('footer.php');
?>
