<?php
    require_once(__DIR__."/bdd.php");

    // Les fonctions sur les tâches sont maintenant dans l'objet Tache (classes/Tache.php),
    // et isAdmin() est devenue la méthode estAdmin() de l'objet User (classes/User.php).

    // liste des statuts (gardée pour les anciens appels : la vraie liste est Tache::STATUTS)
    function getStatuts(){
        return Tache::STATUTS;
    }
?>
