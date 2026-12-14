<?php
// ============================================================
//  catalogue-service : la liste des équipements
//  (la table equipements et les équipements de test sont dans bdd/catalogue.sql)
//
//  Ce fichier ne fait qu'une chose : regarder quelle adresse est demandée
//  et appeler la bonne fonction. Le travail de chaque route est dans routes/.
// ============================================================
require_once 'config.php';                  // la connexion à la base
require_once 'outils.php';                  // reponse(), erreur(), corpsJson()
require_once 'jeton.php';                   // verifierAcces()
require_once 'equipement.php';              // les outils pour les équipements
require_once 'routes/lister.php';
require_once 'routes/voir.php';
require_once 'routes/ajouter.php';
require_once 'routes/modifier.php';

$pdo = getPdo();

// Quelle route est demandée ?
$methode = $_SERVER['REQUEST_METHOD'];
$chemin = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

if ($methode === 'GET' && $chemin === '/api/equipements') {
    listerEquipements($pdo);                            // la liste (public)
}
elseif ($methode === 'GET' && preg_match('#^/api/equipements/(\d+)$#', $chemin, $m)) {
    voirEquipement($pdo, (int) $m[1]);                  // un équipement (public)
}
elseif ($methode === 'POST' && $chemin === '/api/equipements') {
    ajouterEquipement($pdo);                            // ajouter (admin)
}
elseif ($methode === 'PUT' && preg_match('#^/api/equipements/(\d+)$#', $chemin, $m)) {
    modifierEquipement($pdo, (int) $m[1]);              // modifier ou désactiver (admin)
}
else {
    erreur(404, 'Route introuvable');
}
