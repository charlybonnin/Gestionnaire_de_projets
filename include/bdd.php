<?php
// true = on affiche les erreurs PHP à l'écran (pratique pour développer)
// false = on les cache à l'utilisateur et on les écrit seulement dans le journal (à mettre en production)
$modeDev = false;

ini_set('display_errors', $modeDev ? 1 : 0);
ini_set('display_startup_errors', $modeDev ? 1 : 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once(__DIR__.'/securite.php');              // fonctions CSRF
require_once(__DIR__.'/../classes/autoload.php');   // objets BDD, User, Tache, Projet chargés automatiquement

// Les réglages de connexion (hôte, base, login, mot de passe) sont maintenant dans l'objet BDD (classes/BDD.php).
// On n'écrit plus "new PDO(...)" dans les scripts : les objets appellent BDD::requete(...).
?>
