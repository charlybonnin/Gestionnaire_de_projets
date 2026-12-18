<?php
session_start();
require_once(__DIR__.'/include/bdd.php');   // csrfField() et les objets (BDD, User, Tache, Projet)
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- une page peut choisir son titre avec $titrePage avant d'inclure ce fichier -->
    <title><?= htmlspecialchars($titrePage ?? 'Mes tâches') ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
