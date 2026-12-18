<?php
    // Démarrage commun à toutes les pages : session + base de données + objets.
    // À inclure AVANT tout affichage, pour pouvoir encore faire une redirection (header("Location: ...")).
    // require_once : on peut l'inclure plusieurs fois sans problème (header.php l'inclut aussi).
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once(__DIR__.'/bdd.php');      // csrfField() et les objets (BDD, User, Tache, Projet)
    require_once(__DIR__.'/urls.php');     // urlTaches() : liens vers la liste des tâches
    require_once(__DIR__.'/affichage.php');// badgeStatut(), badgePriorite(), dateCourte()
?>
