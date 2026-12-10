<?php
    // Chargement automatique des objets du dossier classes/
    // "new Tache()" ou "Tache::trouver()" charge tout seul classes/Tache.php.
    // Pour ajouter un objet plus tard (User, Projet, BDD...) : il suffit de créer classes/User.php
    // avec "class User { ... }" dedans, sans rien inclure à la main.
    spl_autoload_register(function ($nomClasse) {
        $fichier = __DIR__.'/'.$nomClasse.'.php';
        if (is_file($fichier)) {
            require $fichier;
        }
    });
?>
