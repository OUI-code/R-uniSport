<?php
require_once 'config.php';                  // la connexion à la base
require_once 'outils.php';                  // reponse(), erreur(), corpsJson()
require_once 'jeton.php';                  //creerleJeton() (permet de creer un jeton d'accès pour un utilisateur)
require_once 'login.php';                  // login() (permet de vérifier les identifiants d'un utilisateur et de lui renvoyer un jeton d'accès)

$pdo = getPdo();


$methode = $_SERVER['REQUEST_METHOD'];
$chemin = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');


if ($methode === 'POST' && $chemin === '/api/auth/login') {
    login($pdo);
}
else {
    reponse(404, ['erreur' => 'Route introuvable']);
}