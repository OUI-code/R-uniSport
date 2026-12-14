<?php
// ============================================================
//  GET /api/reservations/mes : les réservations du club connecté (club seulement)
// ============================================================

function mesReservations($pdo) {
    $utilisateur = verifierAcces('club');

    // RG6 : on filtre avec le numéro du club qui est DANS LE JETON (impossible de tricher)
    $req = $pdo->prepare("SELECT " . COLONNES . " FROM reservations WHERE club_id = ? ORDER BY date_reservation, heure_debut");
    $req->execute([$utilisateur['id']]);
    reponse(200, $req->fetchAll());
}
