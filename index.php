<?php
require_once('./include/init.php');

// si l'utilisateur est pas connecté on le renvoie sur le login (objet User)
// (avant tout affichage, sinon la redirection ne peut plus se faire)
$utilisateur = User::exigerConnexion();

$titrePage = 'Mes tâches';
$pageActive = 'taches';
include('header.php');
?>
<main class="tasks-page">
    <?php include('allTasks.php'); ?>
</main>
<?php
include('./include/dialogSuppression.php');
include('footer.php');
?>
