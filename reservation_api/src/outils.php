<?php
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

function verifierAcces(...$rolesAutorises) {

    $role = $_SERVER['HTTP_X_ROLE'] ?? '';

    // Aucun rôle envoyé : on ne sait pas qui c'est
    if ($role === '') {
        erreur(401, 'Authentification requise');
    }

    // Le rôle n'est pas dans la liste des rôles autorisés
    if (!in_array($role, $rolesAutorises, true)) {
        erreur(403, 'Droits insuffisants');
    }

    $id  = $_SERVER['HTTP_X_CLUB_ID'] ?? '';
    $nom = trim($_SERVER['HTTP_X_CLUB_NOM'] ?? '');

    // Pour un club, il faut un numéro valide et un nom
    if ($role === 'club') {
        if (!ctype_digit($id) || (int) $id < 1) {
            erreur(400, 'X-Club-Id doit être un nombre supérieur à 0');
        }
        if ($nom === '' || mb_strlen($nom) > 100) {
            erreur(400, 'X-Club-Nom : texte non vide, 100 caractères maximum');
        }
    }

    return [
        'id'       => (int) $id,
        'nom_club' => $nom,
        'role'     => $role,
    ];
}
