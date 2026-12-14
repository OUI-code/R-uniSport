<?php
// ============================================================
//  outils.php : les petites fonctions que toutes les routes utilisent
//  (répondre en JSON, lire ce que le client envoie)
// ============================================================
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Indian/Reunion');

// Si une erreur imprévue arrive : le détail va dans les logs, le client reçoit un message simple
set_exception_handler(function ($e) {
    error_log('ERREUR : ' . $e->getMessage());
    reponse(500, ['erreur' => 'Erreur interne du serveur']);
});

// Envoie la réponse en JSON avec son code HTTP, puis arrête le script
function reponse($code, $donnees = null) {
    http_response_code($code);
    if ($donnees !== null) {
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// Envoie une erreur : {"erreur": "le message"}
function erreur($code, $message) {
    reponse($code, ['erreur' => $message]);
}

// Lit le JSON envoyé par le client (erreur 400 s'il est mauvais)
function corpsJson() {
    $donnees = json_decode(file_get_contents('php://input'), true);
    if (!is_array($donnees)) {
        erreur(400, 'Corps JSON invalide');
    }
    return $donnees;
}
