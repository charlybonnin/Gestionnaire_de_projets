<?php
require_once(__DIR__.'/include/init.php');   // session + base (déjà fait si la page l'a inclus avant)

// variables que la page peut définir AVANT d'inclure ce fichier :
//   $titrePage  : texte de l'onglet du navigateur (un titre différent pour chaque page)
//   $pageActive : 'dashboard', 'taches' ou 'ajout' -> affiche le menu des pages connectées
$titrePage = $titrePage ?? 'Gestionnaire de projets';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titrePage) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php
// en-tête commun des pages connectées (tableau de bord, tâches, ajout, détail)
if (isset($pageActive) && User::connecte()) {
    include(__DIR__.'/include/nav.php');
}
?>
