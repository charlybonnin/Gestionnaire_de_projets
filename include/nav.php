<?php
    // ===== En-tête commun des pages connectées =====
    // inclus par header.php quand la page a défini $pageActive ('dashboard', 'taches', 'ajout' ou '')
    $moi = User::connecte();
    $liensMenu = [
        'dashboard' => ['./dashboard.php', 'Tableau de bord'],
        'taches'    => ['./index.php',     'Tâches'],
        'ajout'     => ['./addTask.php',   'Ajouter une tâche'],
    ];
?>
<header class="site-header">
    <nav class="main-nav" aria-label="Menu principal">
        <ul>
            <?php foreach ($liensMenu as $cle => [$href, $texte]) { ?>
                <li>
                    <!-- aria-current : la page active est annoncée aux lecteurs d'écran, et mise en évidence en CSS -->
                    <a href="<?= $href ?>"<?= $pageActive === $cle ? ' aria-current="page" class="is-active"' : '' ?>><?= $texte ?></a>
                </li>
            <?php } ?>
        </ul>
        <p class="nav-user">
            <span>Connecté en tant que <strong><?= htmlspecialchars($moi->getUsername()) ?></strong></span>
            <a href="./logout.php">Se déconnecter</a>
        </p>
    </nav>
</header>
