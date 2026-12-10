<?php
    include("./include/bdd.php");

    // Les fonctions sur les tâches sont maintenant dans l'objet Tache (classes/Tache.php).
    // Il ne reste ici que ce qui n'appartient pas encore à un objet.

    // liste des statuts (gardée pour les anciens appels : la vraie liste est Tache::STATUTS)
    function getStatuts(){
        return Tache::STATUTS;
    }

    // role_id 1 = Administrateur
    // (ira dans l'objet User quand on le créera)
    function isAdmin(){
        return isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1;
    }
?>
