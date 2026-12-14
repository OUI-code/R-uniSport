<?php
// ============================================================
//  DELETE /api/reservations/3 : annuler une réservation (club seulement)
// ============================================================

function annulerReservation($pdo, $id) {
    $utilisateur = verifierAcces('club');

    // 1. RG6 : on ne cherche que parmi les réservations de CE club
    $req = $pdo->prepare("SELECT " . COLONNES . " FROM reservations WHERE id = ? AND club_id = ?");
    $req->execute([$id, $utilisateur['id']]);
    $reservation = $req->fetch();
    if ($reservation === false) {
        erreur(404, 'Réservation introuvable');
    }

    // 2. RG4 : annulation seulement si ça commence dans plus de 48 h
    $debut = strtotime($reservation['date'] . ' ' . $reservation['heure_debut']);
    if (!annulationPossible($debut, time())) {
        erreur(409, 'Annulation impossible : la réservation commence dans moins de 48 h');
    }

    // 3. On supprime
    $req = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
    $req->execute([$id]);
    reponse(204);
}
