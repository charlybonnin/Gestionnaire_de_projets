<?php
    include('./include/tasks.php');
    // $utilisateur (objet User connecté) vient de index.php, qui inclut ce fichier

    $statuts = getStatuts();
    $priorites = Tache::PRIORITES;

    // [E6] lit un paramètre de l'URL : renvoie '' s'il est absent ou si ce n'est pas un texte
    // (ex : "?sort[]=x" envoie un tableau, qui ferait planter PHP plus loin)
    function paramGet($nom){
        return isset($_GET[$nom]) && is_string($_GET[$nom]) ? $_GET[$nom] : '';
    }

    // on récupère les filtres envoyés par le formulaire (méthode GET, donc dans l'URL)
    // on garde seulement les valeurs autorisées
    // [E6] on passe par paramGet() au lieu de $_GET directement
    $filtres = [
        'priority'  => isset($priorites[paramGet('priority')]) ? (int)paramGet('priority') : '',
        'status'    => isset($statuts[paramGet('status')]) ? paramGet('status') : '',
        'user_id'   => $utilisateur->estAdmin() && ctype_digit(paramGet('user_id')) ? (int)paramGet('user_id') : '',   // filtre réservé à l'admin
        'date_from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', paramGet('date_from')) ? paramGet('date_from') : '',
        'date_to'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', paramGet('date_to')) ? paramGet('date_to') : '',
    ];
    // est-ce qu'au moins un filtre est rempli ?
    $filtreActif = count(array_filter($filtres)) > 0;

    // [Projet] projet choisi dans la liste déroulante (?projet=3) ; '' = tous les projets
    // on vérifie plus bas, une fois connecté à la base, que ce projet existe vraiment
    // (il n'est pas compté dans $filtreActif : "Réinitialiser" vide les filtres mais garde le projet)
    $filtres['project_id'] = ctype_digit(paramGet('projet')) ? (int)paramGet('projet') : '';

    // ===== [E6] TRI : lecture des paramètres ?sort= et ?order= =====
    // on accepte seulement les valeurs de la liste blanche, sinon tri par N° croissant
    $tri  = array_key_exists(paramGet('sort'), Tache::COLONNES_TRI) ? paramGet('sort') : 'id';
    $sens = paramGet('order') === 'desc' ? 'desc' : 'asc';
    // ===== fin [E6] =====

    // ===== [E6] PAGINATION : lecture des paramètres ?limit= et ?page= =====
    // 10, 20 ou 30 taches par page (10 par défaut), page = nombre entier
    $choixParPage = [10, 20, 30];
    $parPage = in_array((int)paramGet('limit'), $choixParPage) ? (int)paramGet('limit') : 10;
    $page = ctype_digit(paramGet('page')) ? (int)paramGet('page') : 1;
    // ===== fin [E6] =====

    // [Projet] tous les projets pour la liste déroulante, et le projet choisi (objet Projet ou null)
    $projets = Projet::tous();
    $projetChoisi = $filtres['project_id'] !== '' ? Projet::trouver($filtres['project_id']) : null;
    if (!$projetChoisi) {
        $filtres['project_id'] = '';                // projet inexistant dans l'URL -> tous les projets
    }

    // ===== [E6] PAGINATION : calcul du nombre de pages et de l'offset =====
    // on compte d'abord pour savoir combien il y a de pages
    $total = Tache::compter($filtres, $utilisateur);
    $nbPages = max(1, (int)ceil($total / $parPage));
    $page = min(max(1, $page), $nbPages);          // page hors limites (ex : page=99) -> ramenée dans les limites
    $offset = ($page - 1) * $parPage;              // ex : page 3 avec 20 par page -> on saute les 40 premières
    // ===== fin [E6] =====

    // l'admin voit les taches de tout le monde, les autres seulement les leurs (géré dans l'objet Tache)
    // [E6] on envoie en plus le tri, le sens, le nombre par page et l'offset
    $result = Tache::lister($filtres, $utilisateur, $tri, $sens, $parPage, $offset);   // tableau d'objets Tache
    $personnes = $utilisateur->estAdmin() ? User::proprietaires() : [];               // tableau d'objets User

    // ===== [E6] LIENS : garder les filtres, le tri et la page d'un clic à l'autre =====
    // construit un lien vers la liste à partir de l'URL actuelle ($_GET)
    // $changements = ce qu'on veut modifier, ex : ['page' => 3]
    // http_build_query() fabrique "cle=valeur&cle2=valeur2" en encodant les caractères spéciaux
    function urlListe($changements){
        return './index.php?'.http_build_query(array_merge($_GET, $changements));
    }

    // en-tête de colonne cliquable pour trier
    // 1er clic : croissant, 2e clic sur la même colonne : décroissant ; la flèche montre le tri en cours
    // on revient à la page 1 quand on change de tri
    function lienTri($cle, $texte, $tri, $sens){
        $actif = $tri === $cle;
        $nouveauSens = ($actif && $sens === 'asc') ? 'desc' : 'asc';
        $fleche = $actif ? ($sens === 'asc' ? ' ▲' : ' ▼') : ' <span class="sort-hint">↕</span>';
        $titre = $actif && $sens === 'asc' ? 'Trier par ordre décroissant' : 'Trier par ordre croissant';
        // htmlspecialchars : le lien contient des valeurs de l'URL -> on l'échappe (protection XSS)
        return '<a href="'.htmlspecialchars(urlListe(['sort' => $cle, 'order' => $nouveauSens, 'page' => 1])).'"'
             .' class="sort-link'.($actif ? ' sort-active' : '').'" title="'.$titre.'">'.$texte.$fleche.'</a>';
    }
    // ===== fin [E6] =====

    // [Projet] paramètres à garder quand on change de projet : filtres, tri et nombre par page
    // (valeurs déjà vérifiées plus haut ; la page, elle, revient à 1)
    $aGarder = array_filter([
        'priority'  => $filtres['priority'],
        'status'    => $filtres['status'],
        'user_id'   => $filtres['user_id'],
        'date_from' => $filtres['date_from'],
        'date_to'   => $filtres['date_to'],
        'sort'      => $tri,
        'order'     => $sens,
        'limit'     => $parPage,
    ]);
?>

<!-- ===== [Projet] liste déroulante des projets, au milieu de la page, au-dessus des filtres ===== -->
<form method="get" action="./index.php" class="project-picker">
    <?php foreach ($aGarder as $nom => $valeur) { ?>
        <input type="hidden" name="<?= $nom ?>" value="<?= htmlspecialchars($valeur) ?>" />
    <?php } ?>
    <label for="f-projet">Projet</label>
    <!-- onchange : la liste se met à jour dès qu'on choisit un projet -->
    <select name="projet" id="f-projet" onchange="this.form.submit()">
        <option value="">Tous les projets</option>
        <?php foreach ($projets as $projet) { ?>
            <option value="<?= $projet->getId() ?>" <?= $filtres['project_id'] === $projet->getId() ? 'selected' : '' ?>><?= htmlspecialchars($projet->getName()) ?></option>
        <?php } ?>
    </select>
    <!-- sans JavaScript, un bouton pour valider le choix -->
    <noscript><input type="submit" value="Afficher" /></noscript>
</form>
<?php if ($projetChoisi && $projetChoisi->getDescription() !== '') { ?>
    <p class="project-description"><?= htmlspecialchars($projetChoisi->getDescription()) ?></p>
<?php } ?>
<!-- ===== fin [Projet] ===== -->

<!-- [Projet] le projet choisi est déjà sélectionné dans le formulaire d'ajout -->
<a href="./addTask.php<?= $projetChoisi ? '?projet='.$projetChoisi->getId() : '' ?>">Ajouter une tache</a>

<!-- filtres : on peut en remplir plusieurs, ils se cumulent -->
<form method="get" action="./index.php" class="filters">
    <!-- [E6] champs cachés : on garde le tri choisi quand on filtre (la page, elle, revient à 1) -->
    <input type="hidden" name="sort" value="<?= $tri ?>" />
    <input type="hidden" name="order" value="<?= $sens ?>" />
    <!-- [Projet] on garde aussi le projet choisi -->
    <?php if ($projetChoisi) { ?>
        <input type="hidden" name="projet" value="<?= $projetChoisi->getId() ?>" />
    <?php } ?>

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
        <label for="f-from">Échéance du</label>
        <input type="date" name="date_from" id="f-from" value="<?= $filtres['date_from'] ?>" />
    </div>
    <div class="form">
        <label for="f-to">au</label>
        <input type="date" name="date_to" id="f-to" value="<?= $filtres['date_to'] ?>" />
    </div>

    <!-- [E6] PAGINATION : choix du nombre de taches par page -->
    <div class="form">
        <label for="f-limit">Afficher</label>
        <!-- onchange : la liste se met à jour dès qu'on change la valeur, sans cliquer sur Filtrer -->
        <select name="limit" id="f-limit" onchange="this.form.submit()">
            <?php foreach ($choixParPage as $nb) { ?>
                <option value="<?= $nb ?>" <?= $parPage === $nb ? 'selected' : '' ?>><?= $nb ?> par page</option>
            <?php } ?>
        </select>
    </div>
    <!-- fin [E6] -->

    <div class="filters-actions">
        <input type="submit" value="Filtrer" />
        <?php if ($filtreActif) { ?>
            <!-- [Projet] on vide les filtres mais on reste sur le projet choisi -->
            <a href="./index.php<?= $projetChoisi ? '?projet='.$projetChoisi->getId() : '' ?>">Réinitialiser</a>
        <?php } ?>
    </div>
</form>

<!-- [Membres] deux colonnes quand un projet est choisi : les tâches à gauche, les membres du projet à droite -->
<div class="tasks-layout<?= $projetChoisi ? ' with-members' : '' ?>">
<div class="tasks-main">

<!-- [E6] PAGINATION : position dans la liste, ex "Tâches 11 à 20 sur 25" -->
<p class="filters-count">
    <?php if ($total > 0) { ?>
        Tâches <?= $offset + 1 ?> à <?= $offset + count($result) ?> sur <?= $total ?><?= $filtreActif ? ' correspondant aux filtres' : '' ?>
    <?php } ?>
</p>

<?php if ($total == 0) { ?>
    <p><?= $filtreActif ? 'Aucune tâche ne correspond à ces filtres.' : ($projetChoisi ? 'Aucune tâche dans ce projet.' : 'Aucune tâche pour le moment.') ?></p>
<?php } else { ?>
    <table style="border:solid 1px #111">
        <tr>
            <!-- [E6] TRI : en-têtes cliquables (N°, Statut, Début) -->
            <th><?= lienTri('id', 'N°', $tri, $sens) ?></th>
            <th>Titre</th>
            <!-- [Projet] colonne Projet seulement quand on affiche tous les projets -->
            <?php if (!$projetChoisi) { ?><th>Projet</th><?php } ?>
            <th>Description</th>
            <th><?= lienTri('statut', 'Statut', $tri, $sens) ?></th>
            <th>Priorité</th>
            <th><?= lienTri('debut', 'Début', $tri, $sens) ?></th>
            <th>Échéance</th>
            <?php if ($utilisateur->estAdmin()) { ?><th>Personne</th><?php } ?>
            <th></th>
        </tr>
        <?php foreach ($result as $task) { ?>
            <tr style="border:solid 1px #111">
                <!-- [E6] N° sans trous (calculé dans Tache::lister), le lien utilise toujours le vrai id -->
                <td><?= $task->getNumero() ?></td>
                <td><a href="./task.php?id=<?= $task->getId() ?>"><?= htmlspecialchars($task->getTitle()) ?></a></td>
                <?php if (!$projetChoisi) { ?>
                    <td><?= $task->getProjectName() !== null ? htmlspecialchars($task->getProjectName()) : '-' ?></td>
                <?php } ?>
                <td><?= htmlspecialchars($task->getDescription()) ?></td>
                <td><?= $task->getStatutLabel() ?></td>
                <td><?= $task->getPrioriteLabel() ?></td>
                <!-- [E6] date de début ("-" si la tache n'a pas encore commencé) -->
                <td><?= $task->getStartDate() ? date('d/m/Y', strtotime($task->getStartDate())) : '-' ?></td>
                <td><?= $task->getDueDate() ? date('d/m/Y', strtotime($task->getDueDate())) : '-' ?></td>

                <?php if ($utilisateur->estAdmin()) { ?>
                    <!-- colonne en plus pour l'admin : à qui est la tache -->
                    <td><?= htmlspecialchars($task->getUsername()) ?></td>
                <?php } ?>

                <!-- on peut supprimer seulement ses propres taches -->
                <td>
                    <?php if ($task->estProprietaire($utilisateur)) { ?>
                        <!-- formulaire POST + jeton au lieu d'un simple lien (protection CSRF) -->
                        <form action="deleteTask.php" method="post" class="inline-form" onsubmit="return confirm('Supprimer cette tâche ?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= $task->getId() ?>" />
                            <button type="submit" class="link-button">supprimer</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>

    <!-- ===== [E6] PAGINATION : barre « Précédent 1 2 3 Suivant » (affichée seulement s'il y a plus d'une page) ===== -->
    <?php if ($nbPages > 1) { ?>
        <nav class="pagination" aria-label="Pages">
            <!-- "Précédent" désactivé sur la première page -->
            <?php if ($page > 1) { ?>
                <a href="<?= htmlspecialchars(urlListe(['page' => $page - 1])) ?>">« Précédent</a>
            <?php } else { ?>
                <span class="disabled">« Précédent</span>
            <?php } ?>

            <!-- un lien par page, la page courante est mise en évidence -->
            <?php for ($i = 1; $i <= $nbPages; $i++) { ?>
                <?php if ($i == $page) { ?>
                    <span class="current" aria-current="page"><?= $i ?></span>
                <?php } else { ?>
                    <a href="<?= htmlspecialchars(urlListe(['page' => $i])) ?>"><?= $i ?></a>
                <?php } ?>
            <?php } ?>

            <!-- "Suivant" désactivé sur la dernière page -->
            <?php if ($page < $nbPages) { ?>
                <a href="<?= htmlspecialchars(urlListe(['page' => $page + 1])) ?>">Suivant »</a>
            <?php } else { ?>
                <span class="disabled">Suivant »</span>
            <?php } ?>
        </nav>
    <?php } ?>
    <!-- ===== fin [E6] ===== -->
<?php } ?>
</div><!-- fin .tasks-main -->

<?php if ($projetChoisi) { include('./include/membresProjet.php'); } ?>
</div><!-- fin .tasks-layout -->
