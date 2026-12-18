<?php
    include_once('./include/tasks.php');
    // $utilisateur (objet User connecté) vient de index.php, qui inclut ce fichier

    $statuts = getStatuts();
    $priorites = Tache::PRIORITES;

    // [E6] lit un paramètre de l'URL : renvoie '' s'il est absent ou si ce n'est pas un texte
    // (ex : "?sort[]=x" envoie un tableau, qui ferait planter PHP plus loin)
    function paramGet($nom){
        return isset($_GET[$nom]) && is_string($_GET[$nom]) ? $_GET[$nom] : '';
    }

    // ===== FILTRES : on garde seulement les valeurs autorisées =====
    $filtres = [
        'priority'     => isset($priorites[paramGet('priority')]) ? (int)paramGet('priority') : '',
        'status'       => isset($statuts[paramGet('status')]) ? paramGet('status') : '',
        'user_id'      => $utilisateur->estAdmin() && ctype_digit(paramGet('user_id')) ? (int)paramGet('user_id') : '',   // filtre réservé à l'admin
        'date_from'    => Tache::dateValide(paramGet('date_from')) ?? '',
        'date_to'      => Tache::dateValide(paramGet('date_to')) ?? '',
        'echeance'     => isset(Tache::FILTRES_ECHEANCE[paramGet('echeance')]) ? paramGet('echeance') : '',   // retard / semaine
        'commentaires' => paramGet('commentaires') === '1' ? 1 : '',
        'ouvertes'     => paramGet('ouvertes') === '1' ? 1 : '',     // ni terminées ni abandonnées
    ];

    // [Projet] projet choisi : '' = tous, 'aucun' = tâches sans projet, sinon l'id d'un projet qui existe
    $projets = Projet::tous();
    $projetChoisi = null;
    if (paramGet('projet') === 'aucun') {
        $filtres['project_id'] = 'aucun';
    } else {
        $projetChoisi = ctype_digit(paramGet('projet')) ? Projet::trouver(paramGet('projet')) : null;
        $filtres['project_id'] = $projetChoisi ? $projetChoisi->getId() : '';     // projet inexistant -> tous
    }

    // est-ce qu'au moins un filtre est rempli (projet compris) ?
    $filtreActif = count(array_filter($filtres)) > 0;

    // ===== [E6] TRI : liste blanche côté serveur (Tache::COLONNES_TRI), sinon tri par Réf. croissante =====
    $tri  = array_key_exists(paramGet('sort'), Tache::COLONNES_TRI) ? paramGet('sort') : 'id';
    $sens = paramGet('order') === 'desc' ? 'desc' : 'asc';
    $nomsTri = ['id' => 'Réf.', 'titre' => 'Titre', 'projet' => 'Projet', 'priorite' => 'Priorité',
                'statut' => 'Statut', 'debut' => 'Début', 'echeance' => 'Échéance'];

    // ===== [E6] PAGINATION : 10, 20 ou 30 tâches par page (10 par défaut), page bornée plus bas =====
    $choixParPage = [10, 20, 30];
    $parPage = in_array((int)paramGet('limit'), $choixParPage, true) ? (int)paramGet('limit') : 10;
    $page = ctype_digit(paramGet('page')) ? (int)paramGet('page') : 1;

    $total = Tache::compter($filtres, $utilisateur);
    $nbPages = max(1, (int)ceil($total / $parPage));
    $page = min(max(1, $page), $nbPages);          // page=0 ou page=99 -> ramenée entre 1 et la dernière page
    $offset = ($page - 1) * $parPage;

    // l'admin voit les taches de tout le monde, les autres seulement les leurs (géré dans l'objet Tache)
    $result = Tache::lister($filtres, $utilisateur, $tri, $sens, $parPage, $offset);   // tableau d'objets Tache
    $personnes = $utilisateur->estAdmin() ? User::proprietaires() : [];               // tableau d'objets User

    // ===== LIENS : TOUS les paramètres actifs sont repris d'un clic à l'autre =====
    // (valeurs déjà vérifiées ; les valeurs par défaut ne sont pas écrites dans l'URL)
    $paramsActifs = [
        'projet'       => $filtres['project_id'],
        'priority'     => $filtres['priority'],
        'status'       => $filtres['status'],
        'user_id'      => $filtres['user_id'],
        'date_from'    => $filtres['date_from'],
        'date_to'      => $filtres['date_to'],
        'echeance'     => $filtres['echeance'],
        'commentaires' => $filtres['commentaires'],
        'ouvertes'     => $filtres['ouvertes'],
        'sort'         => $tri !== 'id' ? $tri : '',
        'order'        => $sens !== 'asc' ? $sens : '',
        'limit'        => $parPage !== 10 ? $parPage : '',
        'page'         => $page > 1 ? $page : '',
    ];

    // le SEUL helper qui fabrique les liens de la liste (tri, pagination) : urlTaches() de include/urls.php
    // $changements = ce qu'on veut modifier, ex : ['page' => 3]
    function urlListe($changements){
        global $paramsActifs;
        return urlTaches(array_merge($paramsActifs, $changements));
    }

    // en-tête de colonne cliquable pour trier
    // 1er clic : croissant, 2e clic sur la même colonne : décroissant ; la flèche montre le tri en cours
    // on revient à la page 1 quand on change de tri
    function lienTri($cle, $texte, $tri, $sens){
        $actif = $tri === $cle;
        $nouveauSens = ($actif && $sens === 'asc') ? 'desc' : 'asc';
        $fleche = $actif ? ($sens === 'asc' ? ' <span aria-hidden="true">▲</span>' : ' <span aria-hidden="true">▼</span>')
                         : ' <span class="sort-hint" aria-hidden="true">↕</span>';
        $titre = 'Trier par '.mb_strtolower($texte).' ('.($nouveauSens === 'asc' ? 'croissant' : 'décroissant').')';
        // htmlspecialchars : le lien contient des valeurs de l'URL -> on l'échappe (protection XSS)
        return '<a href="'.htmlspecialchars(urlListe(['sort' => $cle, 'order' => $nouveauSens, 'page' => ''])).'"'
             .' class="sort-link'.($actif ? ' sort-active' : '').'" title="'.$titre.'">'.$texte.$fleche.'</a>';
    }
    // attribut aria-sort de l'en-tête : annonce le tri en cours aux lecteurs d'écran
    function ariaSort($cle, $tri, $sens){
        return $tri === $cle ? ' aria-sort="'.($sens === 'asc' ? 'ascending' : 'descending').'"' : '';
    }

    // pages affichées dans la pagination : 1 … 4 5 [6] 7 8 … 20 (null = « … »)
    function pagesAffichees($page, $nbPages){
        $pages = [];
        for ($i = 1; $i <= $nbPages; $i++) {
            if ($i == 1 || $i == $nbPages || abs($i - $page) <= 2) {
                $pages[] = $i;
            } elseif (end($pages) !== null) {
                $pages[] = null;
            }
        }
        return $pages;
    }

    // pour revenir sur cette même liste après une suppression (champ caché "retour")
    $retourListe = http_build_query(array_filter($paramsActifs, function ($v) { return $v !== ''; }));

    $afficherProjet = !$projetChoisi && $filtres['project_id'] !== 'aucun';   // colonne inutile si un seul projet
    $nomProjet = $projetChoisi ? $projetChoisi->getName() : ($filtres['project_id'] === 'aucun' ? 'Sans projet' : null);
?>

<div class="page-title">
    <h1>Mes tâches<?php if ($nomProjet !== null) { ?> <small>· <?= htmlspecialchars($nomProjet) ?></small><?php } ?></h1>
    <!-- [Projet] le projet choisi est déjà sélectionné dans le formulaire d'ajout -->
    <a href="./addTask.php<?= $projetChoisi ? '?projet='.$projetChoisi->getId() : '' ?>" class="add-button">+ Ajouter une tâche</a>
</div>

<?php if ($projetChoisi && $projetChoisi->getDescription() !== '') { ?>
    <p class="project-description"><?= htmlspecialchars($projetChoisi->getDescription()) ?></p>
<?php } ?>

<!-- UN SEUL formulaire GET pour tous les filtres (projet compris) : ils se cumulent -->
<form method="get" action="./index.php" class="filters" role="search" aria-label="Filtrer les tâches">
    <!-- on garde le tri choisi quand on filtre (la page, elle, revient à 1) -->
    <?php if ($paramsActifs['sort'] !== '') { ?><input type="hidden" name="sort" value="<?= $tri ?>" /><?php } ?>
    <?php if ($paramsActifs['order'] !== '') { ?><input type="hidden" name="order" value="<?= $sens ?>" /><?php } ?>

    <div class="form">
        <label for="f-projet">Projet</label>
        <select name="projet" id="f-projet">
            <option value="">Tous les projets</option>
            <?php foreach ($projets as $projet) { ?>
                <option value="<?= $projet->getId() ?>" <?= $filtres['project_id'] === $projet->getId() ? 'selected' : '' ?>><?= htmlspecialchars($projet->getName()) ?></option>
            <?php } ?>
            <option value="aucun" <?= $filtres['project_id'] === 'aucun' ? 'selected' : '' ?>>Sans projet</option>
        </select>
    </div>

    <div class="form">
        <label for="f-priority">Priorité</label>
        <select name="priority" id="f-priority">
            <option value="">Toutes</option>
            <?php foreach ($priorites as $valeur => $texte) { ?>
                <option value="<?= $valeur ?>" <?= $filtres['priority'] === $valeur ? 'selected' : '' ?>><?= $texte ?></option>
            <?php } ?>
        </select>
    </div>

    <div class="form">
        <label for="f-status">Statut</label>
        <select name="status" id="f-status">
            <option value="">Tous</option>
            <?php foreach ($statuts as $valeur => $texte) { ?>
                <option value="<?= $valeur ?>" <?= $filtres['status'] === $valeur ? 'selected' : '' ?>><?= $texte ?></option>
            <?php } ?>
        </select>
    </div>

    <?php if ($utilisateur->estAdmin()) { ?>
        <!-- seulement pour l'admin : les autres ne voient que leurs taches -->
        <div class="form">
            <label for="f-user">Personne</label>
            <select name="user_id" id="f-user">
                <option value="">Tout le monde</option>
                <?php foreach ($personnes as $personne) { ?>
                    <option value="<?= $personne->getId() ?>" <?= $filtres['user_id'] === $personne->getId() ? 'selected' : '' ?>><?= htmlspecialchars($personne->getUsername()) ?></option>
                <?php } ?>
            </select>
        </div>
    <?php } ?>

    <div class="form">
        <label for="f-echeance">Échéance</label>
        <select name="echeance" id="f-echeance">
            <option value="">Toutes</option>
            <?php foreach (Tache::FILTRES_ECHEANCE as $valeur => $texte) { ?>
                <option value="<?= $valeur ?>" <?= $filtres['echeance'] === $valeur ? 'selected' : '' ?>><?= $texte ?></option>
            <?php } ?>
        </select>
    </div>

    <div class="form">
        <label for="f-from">Échéance du</label>
        <input type="date" name="date_from" id="f-from" value="<?= $filtres['date_from'] ?>" />
    </div>
    <div class="form">
        <label for="f-to">au</label>
        <input type="date" name="date_to" id="f-to" value="<?= $filtres['date_to'] ?>" />
    </div>

    <div class="form form-check">
        <input type="checkbox" name="ouvertes" id="f-ouvertes" value="1" <?= $filtres['ouvertes'] ? 'checked' : '' ?> />
        <label for="f-ouvertes">À faire seulement</label>
    </div>

    <div class="form form-check">
        <input type="checkbox" name="commentaires" id="f-commentaires" value="1" <?= $filtres['commentaires'] ? 'checked' : '' ?> />
        <label for="f-commentaires">Avec commentaires</label>
    </div>

    <!-- [E6] PAGINATION : choix du nombre de taches par page -->
    <div class="form">
        <label for="f-limit">Afficher</label>
        <select name="limit" id="f-limit">
            <?php foreach ($choixParPage as $nb) { ?>
                <option value="<?= $nb ?>" <?= $parPage === $nb ? 'selected' : '' ?>><?= $nb ?> par page</option>
            <?php } ?>
        </select>
    </div>

    <div class="filters-actions">
        <button type="submit" class="small-button">Filtrer</button>
        <?php if ($filtreActif) { ?>
            <a href="./index.php">Réinitialiser</a>
        <?php } ?>
    </div>
</form>

<!-- [Membres] deux colonnes quand un projet est choisi : les tâches à gauche, les membres du projet à droite -->
<div class="tasks-layout<?= $projetChoisi ? ' with-members' : '' ?>">
<div class="tasks-main">

<?php if ($total == 0) { ?>
    <div class="empty-state">
        <p><?= $filtreActif ? 'Aucune tâche ne correspond à ces filtres.' : 'Aucune tâche pour le moment.' ?></p>
        <?php if ($filtreActif) { ?>
            <a href="./index.php">Réinitialiser les filtres</a>
        <?php } else { ?>
            <a href="./addTask.php" class="add-button">Ajouter une tâche</a>
        <?php } ?>
    </div>
<?php } else { ?>
    <!-- sur téléphone (< 700 px) chaque ligne devient une carte (voir style.css) -->
    <table class="tasks-table">
        <!-- la légende du tableau dit ce qu'on regarde : position, filtres, tri -->
        <caption>
            Tâches <?= $offset + 1 ?> à <?= $offset + count($result) ?> sur <?= $total ?><?= $filtreActif ? ' correspondant aux filtres' : '' ?>,
            triées par <?= mb_strtolower($nomsTri[$tri]) ?> (<?= $sens === 'asc' ? 'croissant' : 'décroissant' ?>)
        </caption>
        <thead>
            <tr>
                <th scope="col"<?= ariaSort('id', $tri, $sens) ?>><?= lienTri('id', 'Réf.', $tri, $sens) ?></th>
                <th scope="col" class="col-title"<?= ariaSort('titre', $tri, $sens) ?>><?= lienTri('titre', 'Titre', $tri, $sens) ?></th>
                <!-- [Projet] colonne Projet seulement quand on affiche tous les projets -->
                <?php if ($afficherProjet) { ?><th scope="col"<?= ariaSort('projet', $tri, $sens) ?>><?= lienTri('projet', 'Projet', $tri, $sens) ?></th><?php } ?>
                <th scope="col">Description</th>
                <th scope="col"<?= ariaSort('statut', $tri, $sens) ?>><?= lienTri('statut', 'Statut', $tri, $sens) ?></th>
                <th scope="col"<?= ariaSort('priorite', $tri, $sens) ?>><?= lienTri('priorite', 'Priorité', $tri, $sens) ?></th>
                <th scope="col"<?= ariaSort('debut', $tri, $sens) ?>><?= lienTri('debut', 'Début', $tri, $sens) ?></th>
                <th scope="col"<?= ariaSort('echeance', $tri, $sens) ?>><?= lienTri('echeance', 'Échéance', $tri, $sens) ?></th>
                <?php if ($utilisateur->estAdmin()) { ?><th scope="col">Personne</th><?php } ?>
                <th scope="col"><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($result as $task) { $enRetard = $task->estEnRetard(); ?>
            <tr<?= $enRetard ? ' class="is-late"' : '' ?>>
                <!-- [E6] Réf. sans trous (calculée dans Tache::lister), le lien utilise toujours le vrai id -->
                <td data-label="Réf." class="cell-ref"><?= $task->getNumero() ?></td>
                <td data-label="Titre" class="col-title"><a href="./task.php?id=<?= $task->getId() ?>"><?= htmlspecialchars($task->getTitle()) ?></a></td>
                <?php if ($afficherProjet) { ?>
                    <td data-label="Projet"><?= $task->getProjectName() !== null ? htmlspecialchars($task->getProjectName()) : '<span class="muted">Aucun projet</span>' ?></td>
                <?php } ?>
                <!-- description coupée à 2 lignes (texte complet au survol et sur la page de la tâche) -->
                <td data-label="Description">
                    <?php if ($task->getDescription() !== '') { ?>
                        <span class="truncate-2" title="<?= htmlspecialchars($task->getDescription()) ?>"><?= htmlspecialchars($task->getDescription()) ?></span>
                    <?php } else { ?>
                        <span aria-hidden="true">—</span><span class="sr-only">Aucune description</span>
                    <?php } ?>
                </td>
                <td data-label="Statut"><?= badgeStatut($task->getStatus()) ?></td>
                <td data-label="Priorité"><?= badgePriorite($task->getPriority()) ?></td>
                <td data-label="Début" class="nowrap"><?= dateCourte($task->getStartDate()) ?></td>
                <td data-label="Échéance" class="nowrap">
                    <?= dateCourte($task->getDueDate()) ?>
                    <?php if ($enRetard) { ?><span class="badge badge-late">En retard</span><?php } ?>
                </td>

                <?php if ($utilisateur->estAdmin()) { ?>
                    <!-- colonne en plus pour l'admin : à qui est la tache -->
                    <td data-label="Personne"><?= htmlspecialchars($task->getUsername()) ?></td>
                <?php } ?>

                <!-- on peut supprimer seulement ses propres taches -->
                <td class="cell-actions">
                    <?php if ($task->estProprietaire($utilisateur)) { ?>
                        <!-- formulaire POST + jeton (protection CSRF) ; la confirmation se fait dans une boîte de dialogue -->
                        <form action="deleteTask.php" method="post" class="inline-form js-delete-form" data-titre="<?= htmlspecialchars($task->getTitle()) ?>">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= $task->getId() ?>" />
                            <input type="hidden" name="retour" value="<?= htmlspecialchars($retourListe) ?>" />
                            <button type="submit" class="danger" aria-label="Supprimer la tâche <?= htmlspecialchars($task->getTitle()) ?>">Supprimer</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>

    <!-- ===== PAGINATION : « Première ‹ 1 … 4 5 [6] 7 8 … 20 › Dernière » (si plus d'une page) ===== -->
    <?php if ($nbPages > 1) { ?>
        <nav class="pagination" aria-label="Pagination des tâches">
            <?php if ($page > 1) { ?>
                <a href="<?= htmlspecialchars(urlListe(['page' => ''])) ?>" aria-label="Première page">« Première</a>
                <a href="<?= htmlspecialchars(urlListe(['page' => $page - 1 > 1 ? $page - 1 : ''])) ?>" rel="prev" aria-label="Page précédente">‹ Précédente</a>
            <?php } else { ?>
                <span class="disabled" aria-hidden="true">« Première</span>
                <span class="disabled" aria-hidden="true">‹ Précédente</span>
            <?php } ?>

            <?php foreach (pagesAffichees($page, $nbPages) as $i) { ?>
                <?php if ($i === null) { ?>
                    <span class="disabled" aria-hidden="true">…</span>
                <?php } elseif ($i == $page) { ?>
                    <span class="current" aria-current="page"><span class="sr-only">Page </span><?= $i ?></span>
                <?php } else { ?>
                    <a href="<?= htmlspecialchars(urlListe(['page' => $i > 1 ? $i : ''])) ?>" aria-label="Page <?= $i ?>"><?= $i ?></a>
                <?php } ?>
            <?php } ?>

            <?php if ($page < $nbPages) { ?>
                <a href="<?= htmlspecialchars(urlListe(['page' => $page + 1])) ?>" rel="next" aria-label="Page suivante">Suivante ›</a>
                <a href="<?= htmlspecialchars(urlListe(['page' => $nbPages])) ?>" aria-label="Dernière page">Dernière »</a>
            <?php } else { ?>
                <span class="disabled" aria-hidden="true">Suivante ›</span>
                <span class="disabled" aria-hidden="true">Dernière »</span>
            <?php } ?>
        </nav>
    <?php } ?>
<?php } ?>
</div><!-- fin .tasks-main -->

<?php if ($projetChoisi) { include('./include/membresProjet.php'); } ?>
</div><!-- fin .tasks-layout -->
