<?php
$titrePage = 'Tableau de bord';
include('header.php');

// si l'utilisateur est pas connecté on le renvoie sur le login (objet User)
$utilisateur = User::exigerConnexion();

// toutes les requêtes du tableau de bord sont dans l'objet TableauDeBord (classes/TableauDeBord.php)
$tableau = new TableauDeBord($utilisateur);
$stats   = $tableau->statistiques();
$projets = $tableau->projets();
$projetsFiltre = $tableau->listeProjets();

// ===== filtres de « Toutes mes tâches » (formulaire GET) : on garde seulement les valeurs autorisées =====
function paramGet($nom){
    return isset($_GET[$nom]) && is_string($_GET[$nom]) ? $_GET[$nom] : '';
}
$idsAccessibles = array_map(function ($p) { return $p->getId(); }, $projetsFiltre);
$filtres = [
    // seulement un projet dont l'utilisateur est membre (un autre id dans l'URL est ignoré)
    'projet'    => ctype_digit(paramGet('projet')) && in_array((int)paramGet('projet'), $idsAccessibles, true) ? (int)paramGet('projet') : '',
    'statut'    => isset(Tache::STATUTS[paramGet('statut')]) ? paramGet('statut') : '',
    'moi'       => paramGet('moi') === '1',
    // recherche par nom : espaces retirés, longueur limitée à celle d'un titre
    'recherche' => mb_substr(trim(paramGet('q')), 0, Tache::TITRE_MAX),
];
$filtreActif = $filtres['projet'] !== '' || $filtres['statut'] !== '' || $filtres['moi'] || $filtres['recherche'] !== '';
$taches = $tableau->taches($filtres);

// date du jour en français, ex : « vendredi 18 décembre 2026 »
$jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$mois  = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$aujourdhui = $jours[(int)date('w')].' '.(int)date('j').' '.$mois[(int)date('n')].' '.date('Y');
$dateDuJour = date('Y-m-d');

// cartes statistiques : [nombre, texte, explication, classe de couleur]
$cartes = [
    [$stats['projets'],    'Projets',            'auxquels vous participez',     'stat-projets'],
    [$stats['taches'],     'Tâches',             'dans vos projets',             'stat-taches'],
    [$stats['a_realiser'], 'Tâches à réaliser',  'qui vous sont attribuées',     'stat-a-realiser'],
    [$stats['terminees'],  'Tâches terminées',   'parmi celles qui vous sont attribuées', 'stat-terminees'],
];
?>

<main class="dashboard">

    <!-- ===== 1. accueil personnalisé ===== -->
    <header class="dashboard-welcome">
        <div>
            <!-- htmlspecialchars : le login vient de l'utilisateur (protection XSS) ; pas de prénom en base, on affiche le login -->
            <h1>Bonjour <?= htmlspecialchars($utilisateur->getUsername()) ?> !</h1>
            <p>Voici un aperçu de vos projets et de vos tâches.</p>
        </div>
        <div class="welcome-side">
            <p class="today"><time datetime="<?= $dateDuJour ?>"><?= ucfirst($aujourdhui) ?></time></p>
            <p class="welcome-links">
                <a href="./index.php">Liste des tâches</a>
                <a href="./addTask.php">Ajouter une tâche</a>
                <a href="./logout.php">Se déconnecter</a>
            </p>
        </div>
    </header>

    <!-- ===== 2. cartes statistiques ===== -->
    <section aria-label="Statistiques">
        <ul class="stat-cards">
            <?php foreach ($cartes as [$nombre, $texte, $detail, $classe]) { ?>
                <li class="stat-card <?= $classe ?>">
                    <span class="stat-number"><?= $nombre ?></span>
                    <span class="stat-label"><?= $texte ?></span>
                    <span class="stat-detail"><?= $detail ?></span>
                </li>
            <?php } ?>
        </ul>
    </section>

    <!-- ===== 3. mes projets ===== -->
    <section class="dashboard-section" aria-labelledby="titre-projets">
        <h2 id="titre-projets">Mes projets</h2>
        <?php if (count($projets) == 0) { ?>
            <div class="empty">
                <p><strong>Vous n'êtes membre d'aucun projet pour le moment.</strong></p>
                <p>Un chef de projet ou un administrateur peut vous ajouter depuis le panneau « Membres du projet » de la liste des tâches.</p>
            </div>
        <?php } else { ?>
            <ul class="project-cards">
                <?php foreach ($projets as $p) { ?>
                    <li class="project-card">
                        <div class="project-card-head">
                            <h3><?= htmlspecialchars($p['nom']) ?></h3>
                            <span class="project-status project-status-<?= $p['statut'] ?>"><?= TableauDeBord::STATUTS_PROJET[$p['statut']] ?></span>
                        </div>
                        <?php if ($p['role'] !== '') { ?>
                            <p class="project-role">Votre rôle : <strong><?= htmlspecialchars($p['role']) ?></strong></p>
                        <?php } ?>
                        <?php if ($p['description'] !== '') { ?>
                            <p class="project-desc" title="<?= htmlspecialchars($p['description']) ?>"><?= htmlspecialchars($p['description']) ?></p>
                        <?php } ?>
                        <p class="project-counts">
                            <?= $p['terminees'] ?> terminée<?= $p['terminees'] > 1 ? 's' : '' ?>
                            sur <?= $p['total'] ?> tâche<?= $p['total'] > 1 ? 's' : '' ?>
                        </p>
                        <!-- barre de progression : role="progressbar" pour les lecteurs d'écran -->
                        <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $p['pourcent'] ?>"
                             aria-label="Avancement de <?= htmlspecialchars($p['nom']) ?>">
                            <span class="progress-bar" style="width: <?= $p['pourcent'] ?>%"></span>
                        </div>
                        <p class="project-footer">
                            <span class="progress-value"><?= $p['pourcent'] ?> %</span>
                            <a href="./index.php?projet=<?= $p['id'] ?>" class="project-button">Voir le projet<span class="sr-only"> <?= htmlspecialchars($p['nom']) ?></span></a>
                        </p>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>

    <!-- ===== 4. toutes mes tâches ===== -->
    <section class="dashboard-section all-tasks" id="taches" aria-labelledby="titre-taches">
        <h2 id="titre-taches">Toutes mes tâches</h2>

        <?php if (count($projets) > 0) { ?>
        <!-- recherche + filtres (GET) : ils se cumulent ; #taches ramène directement sur cette section -->
        <form method="get" action="./dashboard.php#taches" class="filters" role="search" aria-label="Rechercher et filtrer mes tâches">
            <div class="form form-search">
                <label for="f-q">Rechercher une tâche</label>
                <input type="search" name="q" id="f-q" maxlength="<?= Tache::TITRE_MAX ?>" placeholder="Nom de la tâche…"
                       value="<?= htmlspecialchars($filtres['recherche']) ?>" />
            </div>
            <div class="form">
                <label for="f-projet">Projet</label>
                <select name="projet" id="f-projet">
                    <option value="">Tous mes projets</option>
                    <?php foreach ($projetsFiltre as $projet) { ?>
                        <option value="<?= $projet->getId() ?>" <?= $filtres['projet'] === $projet->getId() ? 'selected' : '' ?>><?= htmlspecialchars($projet->getName()) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form">
                <label for="f-statut">Statut</label>
                <select name="statut" id="f-statut">
                    <option value="">Tous</option>
                    <?php foreach (Tache::STATUTS as $valeur => $texte) { ?>
                        <option value="<?= $valeur ?>" <?= $filtres['statut'] === $valeur ? 'selected' : '' ?>><?= $texte ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form form-check">
                <input type="checkbox" name="moi" id="f-moi" value="1" <?= $filtres['moi'] ? 'checked' : '' ?> />
                <label for="f-moi">Seulement les tâches qui me sont attribuées</label>
            </div>
            <div class="filters-actions">
                <input type="submit" value="Filtrer" />
                <?php if ($filtreActif) { ?><a href="./dashboard.php#taches">Réinitialiser</a><?php } ?>
            </div>
        </form>
        <?php } ?>

        <?php if (count($taches) == 0) { ?>
            <!-- état vide : trois cas différents, avec à chaque fois quoi faire ensuite -->
            <div class="empty">
                <?php if ($filtreActif) { ?>
                    <p><strong>Aucune tâche ne correspond<?= $filtres['recherche'] !== '' ? ' à « '.htmlspecialchars($filtres['recherche']).' »' : '' ?> avec ces filtres.</strong></p>
                    <p><a href="./dashboard.php#taches">Réinitialiser la recherche et les filtres</a></p>
                <?php } elseif (count($projets) == 0) { ?>
                    <p>Les tâches de vos projets apparaîtront ici dès que vous serez membre d'un projet.</p>
                <?php } else { ?>
                    <p><strong>Aucune tâche dans vos projets pour le moment.</strong></p>
                    <p><a href="./addTask.php">Ajouter une tâche</a></p>
                <?php } ?>
            </div>
        <?php } else { ?>
            <table class="task-list">
                <caption><?= count($taches) ?> tâche<?= count($taches) > 1 ? 's' : '' ?>, les plus urgentes en premier</caption>
                <thead>
                    <tr>
                        <th scope="col">Tâche</th>
                        <th scope="col">Projet</th>
                        <th scope="col">Date limite</th>
                        <th scope="col">Priorité</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Attribuée à</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($taches as $t) {
                        $ouverte = !in_array($t->getStatus(), ['done', 'abandoned'], true);
                        $enRetard = $ouverte && $t->getDueDate() !== null && $t->getDueDate() < $dateDuJour;
                        $estMoi = $t->getUserId() === $utilisateur->getId();
                    ?>
                        <tr class="task-row status-<?= $t->getStatus() ?><?= $enRetard ? ' is-late' : '' ?>">
                            <td data-label="Tâche" class="task-name">
                                <?php if ($tableau->peutOuvrir($t)) { ?>
                                    <a href="./task.php?id=<?= $t->getId() ?>"><?= htmlspecialchars($t->getTitle()) ?></a>
                                <?php } else { ?>
                                    <?= htmlspecialchars($t->getTitle()) ?>
                                <?php } ?>
                            </td>
                            <td data-label="Projet">
                                <?php if ($t->getProjectName() !== null) { ?>
                                    <span class="project-tag"><?= htmlspecialchars($t->getProjectName()) ?></span>
                                <?php } else { ?>
                                    <span class="project-tag project-tag-none">Sans projet</span>
                                <?php } ?>
                            </td>
                            <td data-label="Date limite" class="nowrap">
                                <?php if ($t->getDueDate()) { ?>
                                    <time datetime="<?= $t->getDueDate() ?>"><?= date('d/m/Y', strtotime($t->getDueDate())) ?></time>
                                    <?php if ($enRetard) { ?><span class="badge badge-late">En retard</span><?php } ?>
                                <?php } else { ?>
                                    <span aria-hidden="true">—</span><span class="sr-only">Aucune</span>
                                <?php } ?>
                            </td>
                            <td data-label="Priorité"><span class="badge badge-prio-<?= $t->getPriority() ?>"><?= $t->getPrioriteLabel() ?></span></td>
                            <td data-label="Statut"><span class="badge badge-status-<?= $t->getStatus() ?>"><?= $t->getStatutLabel() ?></span></td>
                            <td data-label="Attribuée à"><?= htmlspecialchars($t->getUsername()) ?><?= $estMoi ? ' <span class="me-tag">(vous)</span>' : '' ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </section>
</main>

<?php
include('footer.php');
?>
