<?php
// true = on affiche les erreurs PHP à l'écran (pratique pour développer)
// false = on les cache à l'utilisateur et on les écrit seulement dans le journal (à mettre en production)
$modeDev = false;

ini_set('display_errors', $modeDev ? 1 : 0);
ini_set('display_startup_errors', $modeDev ? 1 : 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once(__DIR__.'/securite.php');   // fonctions CSRF
require_once(__DIR__.'/../classes/autoload.php');   // objets (Tache, puis User, Projet, BDD...) chargés automatiquement

$host = '127.0.0.1';
$db   = 'mon_app';
$user = 'root';
$pass = 'root';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
?>
