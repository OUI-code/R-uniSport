<?php
require_once 'config.php';                  // la connexion à la base
require_once 'outils.php';                  // reponse(), erreur(), corpsJson()
require_once 'jeton.php';                  //creerJeton() (permet de creer un jeton d'accès pour un utilisateur)


$pdo = getPdo();


$methode = $_SERVER['REQUEST_METHOD'];
$chemin = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');


if ($methode === 'POST' && $chemin === '/api/auth/login') {
    reponse(200, ['erreur' => 'Login successful']);
}
else {
    reponse(404, ['erreur' => 'Route introuvable']);
}