<?php
// ============================================================
//  reservation-service : les réservations et leurs règles
//  (la table reservations est dans bdd/reservation.sql, les règles dans rules.php)
//
//  Ce fichier ne fait qu'une chose : regarder quelle adresse est demandée
//  et appeler la bonne fonction. Le travail de chaque route est dans routes/.
// ============================================================
require_once 'config.php';                  // la connexion à la base
require_once 'outils.php';                  // reponse(), erreur(), corpsJson()
require_once 'jeton.php';                   // verifierAcces()
require_once 'rules.php';                   // les règles RG1 à RG4
require_once 'catalogue.php';               // pour interroger le catalogue-service
require_once 'reservation.php';             // les outils pour les réservations
require_once 'routes/reserver.php';
require_once 'routes/mes.php';
require_once 'routes/toutes.php';
require_once 'routes/annuler.php';

$pdo = getPdo();

// Quelle route est demandée ?
$methode = $_SERVER['REQUEST_METHOD'];
$chemin = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

if ($methode === 'POST' && $chemin === '/api/reservations') {
    reserver($pdo);                                     // réserver (club)
}
elseif ($methode === 'GET' && $chemin === '/api/reservations/mes') {
    mesReservations($pdo);                              // mes réservations (club)
}
elseif ($methode === 'GET' && $chemin === '/api/reservations') {
    toutesLesReservations($pdo);                        // toutes les réservations (admin)
}
elseif ($methode === 'DELETE' && preg_match('#^/api/reservations/(\d+)$#', $chemin, $m)) {
    annulerReservation($pdo, (int) $m[1]);              // annuler (club)
}
else {
    erreur(404, 'Route introuvable');
}
