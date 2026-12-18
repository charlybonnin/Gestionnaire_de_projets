<?php
include('header.php');

// si l'utilisateur est pas connecté on le renvoie sur le login (objet User)
$utilisateur = User::exigerConnexion();

// htmlspecialchars : le login vient de l'utilisateur, on l'échappe pour éviter une faille XSS
echo '<p>Connecté en tant que '.htmlspecialchars($utilisateur->getUsername()).' <a href="./dashboard.php">Tableau de bord</a> <a href="./logout.php">Se déconnecter</a></p>';

include('allTasks.php');


include('footer.php');
?>
