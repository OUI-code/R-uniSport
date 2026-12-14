<?php
// ============================================================
//  GET /api/reservations?equipement=&date= : toutes les réservations (admin seulement)
//  Les deux filtres sont facultatifs : /api/reservations?equipement=1&date=2026-12-13
// ============================================================

function toutesLesReservations($pdo) {
    verifierAcces('admin');

    $equipement = $_GET['equipement'] ?? '';
    $date = $_GET['date'] ?? '';

    // On construit la requête petit à petit : "1 = 1" est toujours vrai, on peut donc ajouter des AND derrière
    $sql = "SELECT " . COLONNES . " FROM reservations WHERE 1 = 1";
    $parametres = [];

    if ($equipement !== '') {
        if (!is_string($equipement) || !ctype_digit($equipement)) {
            erreur(400, 'equipement doit être un nombre');
        }
        $sql .= " AND equipement_id = ?";
        $parametres[] = (int) $equipement;
    }
    if ($date !== '') {
        if (!is_string($date) || !dateValide($date)) {
            erreur(400, 'date doit être au format AAAA-MM-JJ');
        }
        $sql .= " AND date_reservation = ?";
        $parametres[] = $date;
    }

    $req = $pdo->prepare($sql . " ORDER BY date_reservation, heure_debut");
    $req->execute($parametres);
    reponse(200, $req->fetchAll());
}
